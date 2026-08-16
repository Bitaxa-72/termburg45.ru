import { AlertTriangle, CalendarDays, Minus, Plus, PlusCircle, Trash2, Users } from 'lucide-react';
import type { WPNonresidentTariffContent } from '@/api/wordpress';

export type ResidencyChoice = 'local' | 'nonresident' | null;

export interface NonresidentVisitorForm {
  fullName: string;
  birthDate: string;
  birthPlace: string;
}

export interface NonresidentApplicationState {
  entryFrom: string;
  entryTo: string;
  visitors: NonresidentVisitorForm[];
  childrenUnder14: number;
  parentConfirm: boolean;
  consent: boolean;
}

export interface NonresidentSettings {
  question: string;
  notice: string;
  yesLabel: string;
  noLabel: string;
  formTitle: string;
  formSubtitle: string;
  entryFromLabel: string;
  entryToLabel: string;
  guestsTitle: string;
  addGuestLabel: string;
  fullNameLabel: string;
  birthDateLabel: string;
  birthPlaceLabel: string;
  childrenUnder14Label: string;
  childNotice: string;
  parentConfirmText: string;
  consentText: string;
  minGuests: number;
  leadDays: number;
}

export const NONRESIDENT_LEAD_BUSINESS_DAYS = 10;

const DEFAULT_SETTINGS: NonresidentSettings = {
  question: 'Вы из Зеленогорска?',
  notice: 'Оформление занимает 10 полных рабочих дней. Подать заявку можно со следующего календарного дня после их окончания. Суббота и воскресенье в срок не входят.',
  yesLabel: 'Да',
  noLabel: 'Нет',
  formTitle: 'Анкета для въезда в Зеленогорск',
  formSubtitle: 'Заполните данные гостей. Эти сведения уйдут администратору вместе с заказом.',
  entryFromLabel: 'Дата въезда',
  entryToLabel: 'Дата выезда',
  guestsTitle: 'Кто едет',
  addGuestLabel: 'Добавить человека',
  fullNameLabel: 'ФИО',
  birthDateLabel: 'Дата рождения',
  birthPlaceLabel: 'Место рождения',
  childrenUnder14Label: 'Дети до 14 лет',
  childNotice: 'Детей до 14 лет не нужно добавлять в список пропусков. Возьмите с собой оригинал свидетельства о рождении ребенка и паспорта родителя.',
  parentConfirmText: 'Подтверждаю, что взрослый участник анкеты является родителем детей до 14 лет.',
  consentText: 'Согласен на обработку персональных данных для оформления разрешения на въезд.',
  minGuests: 3,
  leadDays: NONRESIDENT_LEAD_BUSINESS_DAYS,
};

export function normalizeNonresidentSettings(content?: WPNonresidentTariffContent): NonresidentSettings {
  const minGuests = Math.max(3, Number(content?.minGuests) || DEFAULT_SETTINGS.minGuests);

  return {
    ...DEFAULT_SETTINGS,
    question: content?.question || DEFAULT_SETTINGS.question,
    notice: DEFAULT_SETTINGS.notice,
    yesLabel: content?.yesLabel || DEFAULT_SETTINGS.yesLabel,
    noLabel: content?.noLabel || DEFAULT_SETTINGS.noLabel,
    formTitle: content?.formTitle || DEFAULT_SETTINGS.formTitle,
    formSubtitle: content?.formSubtitle || DEFAULT_SETTINGS.formSubtitle,
    entryFromLabel: content?.entryFromLabel || DEFAULT_SETTINGS.entryFromLabel,
    entryToLabel: content?.entryToLabel || DEFAULT_SETTINGS.entryToLabel,
    guestsTitle: content?.guestsTitle || DEFAULT_SETTINGS.guestsTitle,
    addGuestLabel: content?.addGuestLabel || DEFAULT_SETTINGS.addGuestLabel,
    fullNameLabel: content?.fullNameLabel || DEFAULT_SETTINGS.fullNameLabel,
    birthDateLabel: content?.birthDateLabel || DEFAULT_SETTINGS.birthDateLabel,
    birthPlaceLabel: content?.birthPlaceLabel || DEFAULT_SETTINGS.birthPlaceLabel,
    childrenUnder14Label: content?.childrenUnder14Label || DEFAULT_SETTINGS.childrenUnder14Label,
    childNotice: content?.childNotice || DEFAULT_SETTINGS.childNotice,
    parentConfirmText: content?.parentConfirmText || DEFAULT_SETTINGS.parentConfirmText,
    consentText: content?.consentText || DEFAULT_SETTINGS.consentText,
    minGuests,
    leadDays: NONRESIDENT_LEAD_BUSINESS_DAYS,
  };
}

export function emptyNonresidentVisitor(): NonresidentVisitorForm {
  return {
    fullName: '',
    birthDate: '',
    birthPlace: '',
  };
}

export function createNonresidentVisitors(minGuests: number): NonresidentVisitorForm[] {
  return Array.from({ length: Math.max(1, minGuests) }, emptyNonresidentVisitor);
}

function parseDateInput(value: string): Date | null {
  const match = value.match(/^(\d{4})-(\d{2})-(\d{2})$/);
  if (!match) return null;

  const year = Number(match[1]);
  const month = Number(match[2]) - 1;
  const day = Number(match[3]);
  const date = new Date(year, month, day);

  return date.getFullYear() === year && date.getMonth() === month && date.getDate() === day
    ? date
    : null;
}

export function dateInputValue(date: Date) {
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, '0');
  const day = String(date.getDate()).padStart(2, '0');
  return `${year}-${month}-${day}`;
}

export function addBusinessDays(date: Date, days: number) {
  const next = new Date(date.getFullYear(), date.getMonth(), date.getDate());
  let remaining = Math.max(0, Math.floor(days));

  while (remaining > 0) {
    next.setDate(next.getDate() + 1);
    const dayOfWeek = next.getDay();
    if (dayOfWeek !== 0 && dayOfWeek !== 6) {
      remaining -= 1;
    }
  }

  return next;
}

export function getNonresidentMinDate(leadDays: number, fromDate = new Date()) {
  const completedAt = addBusinessDays(fromDate, Math.max(NONRESIDENT_LEAD_BUSINESS_DAYS, leadDays));
  completedAt.setDate(completedAt.getDate() + 1);
  return dateInputValue(completedAt);
}

export function formatDisplayDate(value: string) {
  const date = parseDateInput(value);
  return date
    ? date.toLocaleDateString('ru-RU', { day: '2-digit', month: '2-digit', year: 'numeric' })
    : value;
}

export function getAgeOnDate(birthDate: string, onDate: string) {
  const birth = parseDateInput(birthDate);
  const target = parseDateInput(onDate);
  if (!birth || !target) return 0;

  let age = target.getFullYear() - birth.getFullYear();
  const monthDelta = target.getMonth() - birth.getMonth();
  if (monthDelta < 0 || (monthDelta === 0 && target.getDate() < birth.getDate())) {
    age -= 1;
  }

  return age;
}

export function isDateBefore(value: string, minValue: string) {
  const date = parseDateInput(value);
  const minDate = parseDateInput(minValue);
  return Boolean(date && minDate && date < minDate);
}

export function validateNonresidentApplication(
  state: NonresidentApplicationState,
  settings: NonresidentSettings,
  minEntryDate: string
) {
  const fromDate = parseDateInput(state.entryFrom);
  const toDate = parseDateInput(state.entryTo);
  const minDate = parseDateInput(minEntryDate);

  if (!fromDate || !toDate) return 'Укажите дату въезда и дату выезда';
  if (minDate && fromDate < minDate) return `Дата въезда должна быть не раньше ${formatDisplayDate(minEntryDate)}`;
  if (toDate < fromDate) return 'Дата выезда не может быть раньше даты въезда';
  if (state.visitors.length < 1) return 'Добавьте минимум одного взрослого участника для оформления пропуска';

  const incompleteVisitor = state.visitors.some((visitor) => (
    !visitor.fullName.trim() || !visitor.birthDate || !visitor.birthPlace.trim()
  ));
  if (incompleteVisitor) return 'Заполните ФИО, дату рождения и место рождения для каждого человека';

  const under14InVisitors = state.visitors.some((visitor) => getAgeOnDate(visitor.birthDate, state.entryFrom) < 14);
  if (under14InVisitors) return 'Детей до 14 лет не нужно вносить в пропуска. Укажите их количество отдельным полем';

  const adultCount = state.visitors.filter((visitor) => getAgeOnDate(visitor.birthDate, state.entryFrom) >= 18).length;
  if (adultCount < 1) return 'В анкете должен быть минимум один взрослый от 18 лет';
  const childrenUnder14 = Math.max(0, Math.floor(Number(state.childrenUnder14) || 0));
  if (state.visitors.length + childrenUnder14 < settings.minGuests) {
    return `В заявке должно быть минимум ${settings.minGuests} человека с учетом детей до 14 лет`;
  }
  if (childrenUnder14 > 0 && !state.parentConfirm) {
    return 'Подтвердите, что взрослый участник анкеты является родителем детей до 14 лет';
  }
  if (!state.consent) return 'Подтвердите согласие на обработку персональных данных';

  return '';
}

export function buildNonresidentPayload(state: NonresidentApplicationState) {
  return {
    entry_from: state.entryFrom,
    entry_to: state.entryTo,
    consent: state.consent,
    children_under_14_count: Math.max(0, Math.floor(Number(state.childrenUnder14) || 0)),
    parent_confirmed: state.childrenUnder14 > 0 ? state.parentConfirm : true,
    visitors: state.visitors.map((visitor) => ({
      full_name: visitor.fullName.trim(),
      birth_date: visitor.birthDate,
      birth_place: visitor.birthPlace.trim(),
    })),
  };
}

interface NonresidentChoicePanelProps {
  settings: NonresidentSettings;
  onSelect: (choice: Exclude<ResidencyChoice, null>) => void;
}

export function NonresidentChoicePanel({ settings, onSelect }: NonresidentChoicePanelProps) {
  return (
    <div className="p-6 space-y-5">
      <div className="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3">
        <p className="text-sm font-medium text-amber-900">{settings.notice}</p>
      </div>
      <div>
        <h3 className="font-heading text-xl font-bold text-text-primary">{settings.question}</h3>
        <div className="mt-4 grid grid-cols-2 gap-3">
          <button
            type="button"
            onClick={() => onSelect('local')}
            className="rounded-xl bg-primary px-4 py-3 text-base font-semibold text-white transition-colors hover:bg-primary-light"
          >
            {settings.yesLabel}
          </button>
          <button
            type="button"
            onClick={() => onSelect('nonresident')}
            className="rounded-xl border border-border bg-surface px-4 py-3 text-base font-semibold text-text-primary transition-colors hover:bg-surface-warm"
          >
            {settings.noLabel}
          </button>
        </div>
      </div>
    </div>
  );
}

interface NonresidentApplicationFieldsProps {
  settings: NonresidentSettings;
  state: NonresidentApplicationState;
  minEntryDate: string;
  onChange: (state: NonresidentApplicationState) => void;
}

export function NonresidentApplicationFields({
  settings,
  state,
  minEntryDate,
  onChange,
}: NonresidentApplicationFieldsProps) {
  const updateVisitor = (index: number, field: keyof NonresidentVisitorForm, value: string) => {
    onChange({
      ...state,
      visitors: state.visitors.map((visitor, visitorIndex) => (
        visitorIndex === index ? { ...visitor, [field]: value } : visitor
      )),
    });
  };

  const addVisitor = () => {
    onChange({ ...state, visitors: [...state.visitors, emptyNonresidentVisitor()] });
  };

  const removeVisitor = (index: number) => {
    if (state.visitors.length <= 1) return;
    onChange({ ...state, visitors: state.visitors.filter((_, visitorIndex) => visitorIndex !== index) });
  };

  const childrenUnder14 = Math.max(0, Math.floor(Number(state.childrenUnder14) || 0));
  const totalGuests = state.visitors.length + childrenUnder14;
  const remainingGuests = Math.max(0, settings.minGuests - totalGuests);
  const remainingWord = remainingGuests === 1 ? 'человека' : 'человек';
  const updateChildrenUnder14 = (value: number) => {
    const nextCount = Math.max(0, Math.floor(value));
    onChange({
      ...state,
      childrenUnder14: nextCount,
      parentConfirm: nextCount > 0 ? state.parentConfirm : false,
    });
  };

  return (
    <div className="rounded-xl border border-border bg-surface px-4 py-4 space-y-4">
      <div>
        <h3 className="font-heading text-lg font-bold text-text-primary">{settings.formTitle}</h3>
        <p className="mt-1 text-sm text-text-secondary">{settings.formSubtitle}</p>
      </div>

      <div className="grid gap-3 sm:grid-cols-2">
        <label className="block">
          <span className="mb-1.5 flex items-center gap-1.5 text-sm font-medium text-text-secondary">
            <CalendarDays className="h-4 w-4 text-primary" />
            {settings.entryFromLabel}
          </span>
          <input
            type="date"
            required
            min={minEntryDate}
            value={state.entryFrom}
            onChange={(event) => onChange({
              ...state,
              entryFrom: event.target.value,
              entryTo: state.entryTo && state.entryTo < event.target.value ? event.target.value : state.entryTo,
            })}
            className="w-full rounded-xl border border-border bg-background px-4 py-2.5 text-text-primary outline-none transition-colors focus:border-primary focus:ring-2 focus:ring-primary/20"
          />
        </label>
        <label className="block">
          <span className="mb-1.5 flex items-center gap-1.5 text-sm font-medium text-text-secondary">
            <CalendarDays className="h-4 w-4 text-primary" />
            {settings.entryToLabel}
          </span>
          <input
            type="date"
            required
            min={state.entryFrom || minEntryDate}
            value={state.entryTo}
            onChange={(event) => onChange({ ...state, entryTo: event.target.value })}
            className="w-full rounded-xl border border-border bg-background px-4 py-2.5 text-text-primary outline-none transition-colors focus:border-primary focus:ring-2 focus:ring-primary/20"
          />
        </label>
      </div>
      <div className="rounded-xl border border-amber-200 bg-amber-50 px-3 py-3">
        <div className="flex gap-2">
          <CalendarDays className="mt-0.5 h-4 w-4 shrink-0 text-amber-700" />
          <p className="text-sm font-medium leading-5 text-amber-900">
            Оформление занимает 10 полных рабочих дней. Въезд доступен со следующего календарного дня,
            даже если он выпадает на выходной. Ближайшая дата въезда: <strong>{formatDisplayDate(minEntryDate)}</strong>.
          </p>
        </div>
      </div>

      <div className="space-y-3">
        <div className="rounded-xl border border-amber-200 bg-amber-50 px-3 py-3">
          <div className="flex gap-2">
            <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0 text-amber-700" />
            <p className="text-sm font-medium leading-5 text-amber-900">{settings.childNotice}</p>
          </div>
        </div>

        <div className="rounded-xl border border-border/70 bg-background px-3 py-3">
          <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div className="flex items-center gap-2">
              <Users className="h-4 w-4 text-primary" />
              <div>
                <p className="text-sm font-semibold text-text-primary">{settings.guestsTitle}</p>
                <p className="text-xs text-text-secondary">
                  Минимум {settings.minGuests}: гости от 14 лет для пропусков плюс дети до 14 лет.
                </p>
              </div>
            </div>
            <div className={`rounded-lg px-3 py-1.5 text-xs font-semibold ${remainingGuests > 0 ? 'bg-amber-100 text-amber-800' : 'bg-success/10 text-success'}`}>
              {totalGuests} из {settings.minGuests}
            </div>
          </div>
          {remainingGuests > 0 && (
            <p className="mt-2 text-xs text-amber-700">
              Добавьте ещё {remainingGuests} {remainingWord}: заполните пропуск для гостя 14+ или укажите ребенка до 14 лет.
            </p>
          )}
        </div>

        <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
          <div className="flex items-center gap-2">
            <div>
              <p className="text-sm font-semibold text-text-primary">Гости для пропусков</p>
              <p className="text-xs text-text-secondary">Заполняйте только тех, кому уже есть 14 лет.</p>
            </div>
          </div>
          <button
            type="button"
            onClick={addVisitor}
            className="inline-flex items-center gap-1.5 rounded-lg border border-border bg-background px-3 py-2 text-xs font-semibold text-text-primary transition-colors hover:bg-surface-warm"
          >
            <PlusCircle className="h-4 w-4" />
            {settings.addGuestLabel}
          </button>
        </div>

        {state.visitors.map((visitor, index) => (
          <div key={index} className="rounded-xl border border-border/70 bg-background p-3">
            <div className="mb-2 flex items-center justify-between gap-3">
              <p className="text-sm font-semibold text-text-primary">
                Пропуск {index + 1}
              </p>
              <button
                type="button"
                onClick={() => removeVisitor(index)}
                disabled={state.visitors.length <= 1}
                className="rounded-lg p-1.5 text-text-secondary transition-colors hover:bg-surface-warm hover:text-red-600 disabled:cursor-not-allowed disabled:opacity-30"
                aria-label="Удалить человека"
              >
                <Trash2 className="h-4 w-4" />
              </button>
            </div>
            <div className="grid gap-3 sm:grid-cols-2">
              <label className="block min-w-0 sm:col-span-2">
                <span className="mb-1.5 block text-xs font-medium text-text-secondary">{settings.fullNameLabel}</span>
                <input
                  type="text"
                  required
                  value={visitor.fullName}
                  onChange={(event) => updateVisitor(index, 'fullName', event.target.value)}
                  placeholder="Фамилия Имя Отчество"
                  className="w-full rounded-lg border border-border bg-white px-3 py-2 text-sm text-text-primary outline-none transition-colors focus:border-primary focus:ring-1 focus:ring-primary/20"
                />
              </label>
              <label className="block">
                <span className="mb-1.5 block text-xs font-medium text-text-secondary">{settings.birthDateLabel}</span>
                <input
                  type="date"
                  required
                  value={visitor.birthDate}
                  onChange={(event) => updateVisitor(index, 'birthDate', event.target.value)}
                  className="w-full rounded-lg border border-border bg-white px-3 py-2 text-sm text-text-primary outline-none transition-colors focus:border-primary focus:ring-1 focus:ring-primary/20"
                />
              </label>
              <label className="block min-w-0">
                <span className="mb-1.5 block text-xs font-medium text-text-secondary">{settings.birthPlaceLabel}</span>
                <input
                  type="text"
                  required
                  value={visitor.birthPlace}
                  onChange={(event) => updateVisitor(index, 'birthPlace', event.target.value)}
                  placeholder="Город или регион"
                  className="w-full rounded-lg border border-border bg-white px-3 py-2 text-sm text-text-primary outline-none transition-colors focus:border-primary focus:ring-1 focus:ring-primary/20"
                />
              </label>
            </div>
          </div>
        ))}

        <div className="rounded-xl border border-border/70 bg-background p-3">
          <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
              <p className="text-sm font-semibold text-text-primary">{settings.childrenUnder14Label}</p>
              <p className="text-xs text-text-secondary">
                Укажите только количество. Данные детей в пропуска не вносятся.
              </p>
            </div>
            <div className="flex items-center gap-2">
              <button
                type="button"
                onClick={() => updateChildrenUnder14(childrenUnder14 - 1)}
                disabled={childrenUnder14 <= 0}
                className="flex h-9 w-9 items-center justify-center rounded-lg border border-border bg-white text-text-primary transition-colors hover:bg-surface-warm disabled:cursor-not-allowed disabled:opacity-40"
                aria-label="Уменьшить количество детей до 14 лет"
              >
                <Minus className="h-4 w-4" />
              </button>
              <input
                type="number"
                min={0}
                step={1}
                value={childrenUnder14}
                onChange={(event) => updateChildrenUnder14(Number(event.target.value))}
                className="h-9 w-20 rounded-lg border border-border bg-white px-3 text-center text-sm font-semibold text-text-primary outline-none transition-colors focus:border-primary focus:ring-1 focus:ring-primary/20"
              />
              <button
                type="button"
                onClick={() => updateChildrenUnder14(childrenUnder14 + 1)}
                className="flex h-9 w-9 items-center justify-center rounded-lg border border-border bg-white text-text-primary transition-colors hover:bg-surface-warm"
                aria-label="Увеличить количество детей до 14 лет"
              >
                <Plus className="h-4 w-4" />
              </button>
            </div>
          </div>
        </div>

        {childrenUnder14 > 0 && (
          <label className="flex gap-3 rounded-xl border border-border bg-background px-3 py-3">
            <input
              type="checkbox"
              required
              checked={state.parentConfirm}
              onChange={(event) => onChange({ ...state, parentConfirm: event.target.checked })}
              className="mt-0.5 h-4 w-4 rounded border-border text-primary focus:ring-primary/30"
            />
            <span className="text-sm text-text-secondary">{settings.parentConfirmText}</span>
          </label>
        )}
      </div>

      <label className="flex gap-3 rounded-xl border border-border bg-background px-3 py-3">
        <input
          type="checkbox"
          required
          checked={state.consent}
          onChange={(event) => onChange({ ...state, consent: event.target.checked })}
          className="mt-0.5 h-4 w-4 rounded border-border text-primary focus:ring-primary/30"
        />
        <span className="text-sm text-text-secondary">{settings.consentText}</span>
      </label>
    </div>
  );
}
