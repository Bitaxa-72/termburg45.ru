type MailRuCounter = Array<Record<string, unknown>>;
type YandexMetrika = (id: number, method: string, goal: string) => void;

type GoalWindow = Window & {
  _tmr?: MailRuCounter;
  ym?: YandexMetrika;
};

export function trackPurchaseFormSubmit() {
  const target = window as GoalWindow;

  target._tmr?.push({ type: 'reachGoal', id: 3785702, goal: 'send_form_45' });

  if (typeof target.ym === 'function') {
    target.ym(109689320, 'reachGoal', 'yandex_form_send');
  }
}
