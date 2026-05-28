#!/bin/bash
# ============================================================================
# Termburg — Production Deploy на Beget (termburg45.ru)
# ============================================================================
#
# Что делает:
# 1. Собирает фронтенд (vite build + prerender статических HTML по маршрутам)
# 2. Создаёт snapshot текущей версии на сервере (на случай отката)
# 3. Загружает новый build/: HTML/прочее синхронизирует с --delete, assets/ догружает без удаления старых хэшей
# 4. НЕ трогает: wp-admin/, wp-content/, wp-includes/, wp-config.php, wp-index.php
# 5. После заливки — sanity-check: curl главной + одной prerender'енной страницы
#
# Почему assets/ без --delete:
# Открытая вкладка может держать старый app/chunk и запросить lazy chunk уже после деплоя.
# Если удалить старый assets/PricingPage-*.js сразу, Apache отдаст SPA index.html как text/html,
# а браузер сломает dynamic import по MIME. Хэшированные assets безопасно держать рядом с новой сборкой.
#
# Использование:
#   bash deploy-production.sh                    # обычный деплой
#   bash deploy-production.sh --skip-build       # без сборки (если build/ уже свежий)
#   bash deploy-production.sh --rollback         # откатиться на предыдущий snapshot
# ============================================================================

set -euo pipefail

# Конфигурация Beget — значения читаются из переменных окружения или из deploy.env (см. deploy.env.example)
# Никогда не коммитьте реальные логины/хосты. Скопируйте deploy.env.example в deploy.env и заполните.
if [ -f "$(dirname "$0")/deploy.env" ]; then
  # shellcheck disable=SC1091
  source "$(dirname "$0")/deploy.env"
fi

SSH_KEY="${SSH_KEY:-$HOME/.ssh/beget_termburg}"
SSH_USER="${SSH_USER:?SSH_USER not set — заполните deploy.env}"
SSH_HOST="${SSH_HOST:?SSH_HOST not set — заполните deploy.env}"
REMOTE_DIR="${REMOTE_DIR:?REMOTE_DIR not set — заполните deploy.env}"
LOCAL_BUILD="${LOCAL_BUILD:-frontend/build}"
HIDDEN_LOGIN_SLUG="${HIDDEN_LOGIN_SLUG:-}"

# Защищённые от удаления пути на сервере (WordPress)
PROTECTED=(
  "wp-admin"
  "wp-content"
  "wp-includes"
  "wp-config.php"
  "wp-index.php"
  "wp-login.php"
  "wp-cron.php"
  "wp-blog-header.php"
  "wp-comments-post.php"
  "wp-links-opml.php"
  "wp-load.php"
  "wp-mail.php"
  "wp-settings.php"
  "wp-signup.php"
  "wp-trackback.php"
  "xmlrpc.php"
  "readme.html"
  "license.txt"
)

# rsync exclude flags для защищённых путей
EXCLUDES=()
for p in "${PROTECTED[@]}"; do
  EXCLUDES+=("--exclude=$p")
done

# ----------------------------------------------------------------------------
# Парсинг аргументов
# ----------------------------------------------------------------------------
SKIP_BUILD=false
ROLLBACK=false
for arg in "$@"; do
  case $arg in
    --skip-build) SKIP_BUILD=true ;;
    --rollback)   ROLLBACK=true ;;
    *) echo "Неизвестный аргумент: $arg"; exit 1 ;;
  esac
done

# ----------------------------------------------------------------------------
# Rollback
# ----------------------------------------------------------------------------
if [ "$ROLLBACK" = true ]; then
  echo "🔄 Rollback на предыдущую версию..."
  ssh -i "$SSH_KEY" "$SSH_USER@$SSH_HOST" "
    set -e
    cd '$REMOTE_DIR/..'
    if [ ! -d snapshots/previous ]; then
      echo '❌ Snapshot не найден. Откат невозможен.'
      exit 1
    fi
    rsync -a --delete ${EXCLUDES[*]/#/} snapshots/previous/ '$REMOTE_DIR/'
    echo '✅ Откат выполнен.'
  "
  exit 0
fi

# ----------------------------------------------------------------------------
# Сборка
# ----------------------------------------------------------------------------
if [ "$SKIP_BUILD" = false ]; then
  echo "📦 [1/5] Сборка фронтенда (vite build + prerender)..."
  cd frontend
  npm run build
  cd ..

  if [ ! -d "$LOCAL_BUILD" ]; then
    echo "❌ Папка $LOCAL_BUILD не создана. Прерываю."
    exit 1
  fi

  # Sanity-check: убедимся что в build/assets ровно один файл AboutPage-*.js
  ABOUT_COUNT=$(find "$LOCAL_BUILD/assets" -name "AboutPage-*.js" 2>/dev/null | wc -l)
  if [ "$ABOUT_COUNT" -gt 1 ]; then
    echo "⚠️  В локальной сборке $ABOUT_COUNT файлов AboutPage-*.js — ожидался 1."
    echo "    Это значит что Vite по какой-то причине разбил AboutPage на несколько чанков."
    echo "    Не критично, но после деплоя проверь что на сервере не больше."
  fi

  FIXED_APP_COUNT=$(find "$LOCAL_BUILD/assets" \( -name "app-v2.js" -o -name "app-v2.css" \) 2>/dev/null | wc -l)
  if [ "$FIXED_APP_COUNT" -gt 0 ]; then
    echo "❌ В сборке остались фиксированные app-v2.js/app-v2.css. Ожидались хэшированные app-[hash].js/css."
    exit 1
  fi

  # Sanity-check: prerender создал /about/index.html и т.д.
  if [ ! -f "$LOCAL_BUILD/about/index.html" ]; then
    echo "❌ Prerender не сработал — нет $LOCAL_BUILD/about/index.html"
    echo "    Проверь scripts/prerender-meta.mjs"
    exit 1
  fi
  echo "✅ Сборка готова, prerender создал статические HTML"
fi

if [ -f "$LOCAL_BUILD/.htaccess" ] && grep -q 'HIDDEN_LOGIN_SLUG' "$LOCAL_BUILD/.htaccess"; then
  if [ -z "$HIDDEN_LOGIN_SLUG" ]; then
    echo "❌ HIDDEN_LOGIN_SLUG not set — укажите реальный slug WPS Hide Login в deploy.env"
    exit 1
  fi
  ESCAPED_HIDDEN_LOGIN_SLUG=$(printf '%s' "$HIDDEN_LOGIN_SLUG" | sed 's/[\/&]/\\&/g')
  sed -i.bak "s/HIDDEN_LOGIN_SLUG/$ESCAPED_HIDDEN_LOGIN_SLUG/g" "$LOCAL_BUILD/.htaccess"
  rm -f "$LOCAL_BUILD/.htaccess.bak"
  echo "✅ .htaccess подготовлен: скрытый login slug подставлен из deploy.env"
fi

# ----------------------------------------------------------------------------
# Snapshot текущей версии (для rollback)
# ----------------------------------------------------------------------------
echo "📸 [2/5] Snapshot текущей версии..."
ssh -i "$SSH_KEY" "$SSH_USER@$SSH_HOST" "
  set -e
  mkdir -p '$REMOTE_DIR/../snapshots'
  if [ -d '$REMOTE_DIR/../snapshots/current' ]; then
    rm -rf '$REMOTE_DIR/../snapshots/previous'
    mv '$REMOTE_DIR/../snapshots/current' '$REMOTE_DIR/../snapshots/previous'
  fi
  mkdir -p '$REMOTE_DIR/../snapshots/current'
  rsync -a --delete '$REMOTE_DIR/' '$REMOTE_DIR/../snapshots/current/'
"
echo "✅ Snapshot создан"

# ----------------------------------------------------------------------------
# Загрузка новой версии
# ----------------------------------------------------------------------------
echo "📤 [3/5] Загрузка на сервер ($SSH_HOST)..."
ssh -i "$SSH_KEY" "$SSH_USER@$SSH_HOST" "mkdir -p '$REMOTE_DIR/assets'"

rsync -avz --delete \
  "${EXCLUDES[@]}" \
  --exclude=assets/ \
  -e "ssh -i $SSH_KEY" \
  "$LOCAL_BUILD/" \
  "$SSH_USER@$SSH_HOST:$REMOTE_DIR/"

rsync -avz \
  -e "ssh -i $SSH_KEY" \
  "$LOCAL_BUILD/assets/" \
  "$SSH_USER@$SSH_HOST:$REMOTE_DIR/assets/"

echo "✅ Файлы загружены"

# ----------------------------------------------------------------------------
# Sanity-check на сервере: один AboutPage-*.js
# ----------------------------------------------------------------------------
echo "🔍 [4/5] Проверка на сервере..."
REMOTE_ABOUT_COUNT=$(ssh -i "$SSH_KEY" "$SSH_USER@$SSH_HOST" "find '$REMOTE_DIR/assets' -name 'AboutPage-*.js' 2>/dev/null | wc -l")
echo "    Файлов AboutPage-*.js на сервере: $REMOTE_ABOUT_COUNT (старые хэшированные ассеты сохраняются для открытых вкладок)"
if [ "$REMOTE_ABOUT_COUNT" -lt 1 ]; then
  echo "❌ На сервере не найден AboutPage-*.js"
  exit 1
fi

# Проверка что .htaccess загружен
HTACCESS_OK=$(ssh -i "$SSH_KEY" "$SSH_USER@$SSH_HOST" "test -f '$REMOTE_DIR/.htaccess' && echo yes || echo no")
echo "    .htaccess на месте: $HTACCESS_OK"

# Проверка что prerender'енные страницы загружены
ABOUT_HTML=$(ssh -i "$SSH_KEY" "$SSH_USER@$SSH_HOST" "test -f '$REMOTE_DIR/about/index.html' && echo yes || echo no")
echo "    /about/index.html: $ABOUT_HTML"

# ----------------------------------------------------------------------------
# Smoke-test через curl
# ----------------------------------------------------------------------------
echo "🌐 [5/5] Smoke-test через curl..."
HOME_TITLE=$(curl -s https://termburg45.ru/ | grep -oP '(?<=<title>)[^<]+' | head -1)
ABOUT_TITLE=$(curl -s https://termburg45.ru/about | grep -oP '(?<=<title>)[^<]+' | head -1)
echo "    Главная title: $HOME_TITLE"
echo "    /about title:  $ABOUT_TITLE"

if [ "$HOME_TITLE" = "$ABOUT_TITLE" ]; then
  echo "❌ ОШИБКА: title главной и /about совпадают!"
  echo "    Это значит prerender или .htaccess не работают на проде."
  echo "    Проверь что .htaccess корректный и mod_rewrite включён."
  exit 1
fi

echo ""
echo "🎉 Деплой завершён успешно!"
echo "🌐 https://termburg45.ru"
echo ""
echo "Откат: bash deploy-production.sh --rollback"
