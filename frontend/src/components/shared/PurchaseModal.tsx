import { useState, useEffect, useCallback, useRef, useMemo } from 'react';
import { X, CheckCircle, Phone, Users, Baby, Ticket, ChevronDown, Calendar, Clock, Minus, Plus, UserPlus, Loader2, Eye, EyeOff, Copy, Check, AlertCircle, CreditCard } from 'lucide-react';
import { useBooking, type CheckoutLineItem } from '@/context/BookingContext';
import { useAuth } from '@/context/AuthContext';
import LegalConsents from '@/components/shared/LegalConsents';
import type { PricingSlot } from '@/data/pricing';
import { bookingsApi, paymentsApi, type ServiceType } from '@/services/api';
import { getApiUrl, sanitizePricingResponse } from '@/api/wordpress';
import { findPricingSlot, formatDateRu, getDefaultTariffId, getTariffAvailableUntil, getTariffLabel, getTariffNoticeLines, getTariffOptions, getTariffTimeWindow, getTariffTimeWindowText, isDateAfter, isGroupPromoTariffId, isGroupPromoTariffLabel, isTimeOutsideTariffWindow, normalizeNoticeLines, normalizeTimeValue, tariffUsesFridayWeekendAllDay, type TariffOption } from '@/utils/pricingTariffs';
import { cleanPaymentReturnUrl, clearPendingCheckout, getPaymentReturnParams, getPendingCheckout, markPendingCheckoutConfirmed, savePendingCheckout } from '@/utils/paymentReturn';
import { trackPurchaseFormSubmit } from '@/utils/formGoals';
import {
  NonresidentApplicationFields,
  NonresidentChoicePanel,
  buildNonresidentPayload,
  createNonresidentVisitors,
  getNonresidentMinDate,
  isDateBefore,
  normalizeNonresidentSettings,
  validateNonresidentApplication,
  type NonresidentApplicationState,
  type ResidencyChoice,
} from '@/components/shared/NonresidentGate';

// Generate random password
function generatePassword(length = 12): string {
  const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
  return Array.from({ length }, () => chars[Math.floor(Math.random() * chars.length)]).join('');
}

type TicketType = 'adult' | 'child';

function normalizePricingSlots(slots: PricingSlot[] | undefined): PricingSlot[] {
  if (!Array.isArray(slots)) return [];

  return slots.map((slot) => ({
    ...slot,
    id: String(slot.id),
    adultPrice: Number(slot.adultPrice) || 0,
    childPrice: Number(slot.childPrice) || 0,
    noticeLines: normalizeNoticeLines(slot.noticeLines),
    purchaseTimeFrom: normalizeTimeValue(slot.purchaseTimeFrom),
    purchaseTimeTo: normalizeTimeValue(slot.purchaseTimeTo),
  }));
}

function isWeekend(dateStr: string) {
  const d = new Date(dateStr);
  const day = d.getDay();
  return day === 0 || day === 6;
}

function isFriday(dateStr: string) {
  const d = new Date(dateStr);
  return d.getDay() === 5;
}

function isSpecialWeekendDate(dateStr: string, specialWeekendDates: Set<string>) {
  return dateStr !== '' && specialWeekendDates.has(dateStr);
}

function isFridayWeekendTime(timeStr: string) {
  const [hours = '0', minutes = '0'] = timeStr.split(':');
  return Number(hours) * 60 + Number(minutes) >= 18 * 60;
}

function normalizeRestrictionTariff(value: unknown) {
  return String(value ?? '')
    .toLocaleLowerCase('ru-RU')
    .replace(/^(будни|выходные\s*\/\s*праздники)\s*[—-]\s*/u, '')
    .replace(/\s+/g, ' ')
    .trim();
}

function isTimeBeforeLimit(timeStr: string, limit: string) {
  const parse = (value: string) => {
    const match = String(value || '').match(/^(\d{1,2}):(\d{2})/);
    if (!match) return null;
    return Number(match[1]) * 60 + Number(match[2]);
  };
  const time = parse(timeStr);
  const end = parse(limit);
  return time === null || (end !== null && time < end);
}

function isMorningEntryRestrictionTariff(label: string, restriction: any) {
  const target = normalizeRestrictionTariff(label);
  const tariffs = Array.isArray(restriction?.tariffs) ? restriction.tariffs : [];
  return tariffs.some((item: unknown) => normalizeRestrictionTariff(item) === target);
}

function isMorningEntryRestrictionBlocked(dateStr: string, timeStr: string, label: string, restriction: any) {
  return Boolean(restriction?.enabled)
    && dateStr === restriction.date
    && isMorningEntryRestrictionTariff(label, restriction)
    && isTimeBeforeLimit(timeStr, restriction.untilTime || '12:00');
}

function getTicketTariffId(itemName: string, tariffOptions: TariffOption[]) {
  const lower = itemName.toLowerCase();
  return tariffOptions.find((option) => lower.includes(option.label.toLowerCase()))?.id
    ?? getDefaultTariffId(tariffOptions);
}

function formatDateInputValue(date: Date) {
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, '0');
  const day = String(date.getDate()).padStart(2, '0');
  return `${year}-${month}-${day}`;
}

function getToday() {
  return formatDateInputValue(new Date());
}

function getMaxDate() {
  const d = new Date();
  d.setDate(d.getDate() + 90);
  return formatDateInputValue(d);
}

function earlierDate(first: string, second: string) {
  if (!first) return second;
  if (!second) return first;
  return first < second ? first : second;
}

const SERVICE_KEYWORDS = ['парение', 'парения', 'spa', 'массаж', 'процедур', 'скраб', 'пилинг', 'обёртыван', 'пихтовый'];
const TICKET_KEYWORDS = ['будни', 'выходные', 'час', 'безлимит'];
const NON_VISIT_PURCHASE_KEYWORDS = ['абонемент', 'сертификат', 'бокс', 'мерч'];

function isNonVisitPurchase(itemName: string): boolean {
  const lower = itemName.toLowerCase();
  return NON_VISIT_PURCHASE_KEYWORDS.some((k) => lower.includes(k));
}

function hasServiceKeyword(itemName: string): boolean {
  const lower = itemName.toLowerCase();
  return SERVICE_KEYWORDS.some((k) => lower.includes(k));
}

function isServicePurchase(itemName: string): boolean {
  if (isNonVisitPurchase(itemName)) return false;
  return hasServiceKeyword(itemName);
}

function isTicketPurchase(itemName: string, tariffOptions: TariffOption[]): boolean {
  const lower = itemName.toLowerCase();
  if (isNonVisitPurchase(itemName)) return false;
  if (hasServiceKeyword(itemName)) return false;

  return TICKET_KEYWORDS.some((k) => lower.includes(k))
    || tariffOptions.some((option) => lower.includes(option.label.toLowerCase()));
}

// Determine service type from item name
function getServiceType(itemName: string): ServiceType {
  const lower = itemName.toLowerCase();
  if (lower.includes('массаж')) return 'MASSAGE';
  if (lower.includes('spa') || lower.includes('спа')) return 'SPA';
  if (lower.includes('хаммам')) return 'HAMMAM';
  if (lower.includes('баня') || lower.includes('парен') || lower.includes('сауна')) return 'SAUNA';
  if (lower.includes('пакет') || lower.includes('комплекс')) return 'PACKAGE';
  return 'SPA';
}

function formatPhone(value: string): string {
  const digits = value.replace(/\D/g, '');
  if (digits.length <= 1) return '+7';
  if (digits.length <= 4) return `+7 (${digits.slice(1)}`;
  if (digits.length <= 7) return `+7 (${digits.slice(1, 4)}) ${digits.slice(4)}`;
  if (digits.length <= 9) return `+7 (${digits.slice(1, 4)}) ${digits.slice(4, 7)}-${digits.slice(7)}`;
  return `+7 (${digits.slice(1, 4)}) ${digits.slice(4, 7)}-${digits.slice(7, 9)}-${digits.slice(9, 11)}`;
}

function isValidCertificateAmount(amount: number): boolean {
  return Number.isFinite(amount) && amount >= 1000 && amount <= 99999999 && amount % 500 === 0;
}

function normalizeCheckoutLineItems(items: CheckoutLineItem[] | undefined): CheckoutLineItem[] {
  if (!Array.isArray(items)) return [];

  return items
    .map((item) => ({
      ...item,
      name: String(item.name || '').trim(),
      price: Number(item.price) || 0,
      quantity: Math.max(1, Math.floor(Number(item.quantity) || 1)),
      duration: String(item.duration || '').trim(),
    }))
    .filter((item) => item.name && item.price > 0);
}

function ticketLineName(label: string, type: 'adult' | 'child') {
  const suffix = type === 'adult' ? 'взрослый' : 'детский';
  return `${label || 'Входной билет'} ${suffix}`;
}

export default function PurchaseModal() {
  const { purchaseOpen, purchaseItem, closeModal } = useBooking();
  const { isAuthenticated, user, register } = useAuth();
  const paymentPreview = import.meta.env.DEV
    ? new URLSearchParams(window.location.search).get('payment-preview')
    : null;
  const isPaymentPreview = paymentPreview === 'success' || paymentPreview === 'registered';
  const paymentReturn = useMemo(() => getPaymentReturnParams(), []);

  // WP pricing data only: empty ACF means no fallback tariffs.
  const [wpPricing, setWpPricing] = useState<any>(null);
  useEffect(() => {
    let cancelled = false;
    const loadPricing = () => {
      fetch(getApiUrl('/pricing'))
        .then(r => r.ok ? r.json() : null)
        .then(data => { if (!cancelled && data) setWpPricing(sanitizePricingResponse(data)); })
        .catch(() => {});
    };

    loadPricing();
    const interval = window.setInterval(loadPricing, 60000);

    return () => {
      cancelled = true;
      window.clearInterval(interval);
    };
  }, []);
  const weekdayPricing: PricingSlot[] = normalizePricingSlots(wpPricing?.weekday);
  const weekendPricing: PricingSlot[] = normalizePricingSlots(wpPricing?.weekend);
  const specialWeekendDates = useMemo(
    () => new Set<string>(Array.isArray(wpPricing?.specialWeekendDates) ? wpPricing.specialWeekendDates : []),
    [wpPricing]
  );
  const pricingContent = wpPricing?.pricingContent ?? {};
  const morningEntryRestriction = wpPricing?.morningEntryRestriction;
  const morningEntryRestrictionNotice = morningEntryRestriction?.notice || '18.07 до 12:00 нахождение в комплексе бесплатное. После 12:00 для гостей без оплаченного тарифа действует поминутная тарификация.';
  const modalText = pricingContent.purchaseModal ?? {};
  const nonresidentSettings = useMemo(
    () => normalizeNonresidentSettings(pricingContent.nonresidentTariff),
    [pricingContent.nonresidentTariff]
  );
  const tariffOptions = useMemo(
    () => getTariffOptions(weekdayPricing, weekendPricing),
    [weekdayPricing, weekendPricing]
  );
  const defaultTariffId = useMemo(() => getDefaultTariffId(tariffOptions), [tariffOptions]);
  const hasVisitTariffs = tariffOptions.length > 0;
  const childUnder6Price = wpPricing?.childUnder6 ?? 0;
  const childNoteText = (modalText.childNote || pricingContent.childNote || 'Дети до 6 лет включительно — {price} ₽ безлимит')
    .replace('{price}', childUnder6Price.toLocaleString('ru-RU'));
  const fixedVisitDate = purchaseItem?.fixedVisitDate || '';
  const fixedVisitTime = purchaseItem?.fixedVisitTime || '';
  const [step, setStep] = useState<'form' | 'processing' | 'success' | 'register' | 'error'>('form');
  const [name, setName] = useState('');
  const [phone, setPhone] = useState('');
  const [email, setEmail] = useState('');
  const [recipientName, setRecipientName] = useState('');

  // Validation state
  const [emailTouched, setEmailTouched] = useState(false);
  const [phoneTouched, setPhoneTouched] = useState(false);
  const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  const emailError = emailTouched && email && !emailPattern.test(email) ? 'Введите корректный email' : '';
  const phoneDigits = phone.replace(/\D/g, '');
  const phoneError = phoneTouched && phone && phoneDigits.length > 1 && phoneDigits.length < 11 ? 'Введите корректный номер телефона' : '';

  const handlePhoneChange = (value: string) => {
    setPhone(formatPhone(value));
  };
  const [visitDate, setVisitDate] = useState('');
  const [visitTime, setVisitTime] = useState('12:00');

  // Registration state
  const [generatedPassword, setGeneratedPassword] = useState('');
  const [accountHandledByCheckout, setAccountHandledByCheckout] = useState(false);
  const [showPassword, setShowPassword] = useState(false);
  const [isRegistering, setIsRegistering] = useState(false);
  const [registerError, setRegisterError] = useState('');
  const [copied, setCopied] = useState(false);
  const [ticketType, setTicketType] = useState<TicketType>('adult');
  const [addTicket, setAddTicket] = useState(false);
  const [ticketDate, setTicketDate] = useState('');
  const [ticketTariff, setTicketTariff] = useState(defaultTariffId);
  const [fridayTime, setFridayTime] = useState<'before18' | 'after18'>('before18');
  const [adults, setAdults] = useState(1);
  const [children, setChildren] = useState(0);
  const [residencyChoice, setResidencyChoice] = useState<ResidencyChoice>(null);
  const [nonresidentApplication, setNonresidentApplication] = useState<NonresidentApplicationState>({
    entryFrom: '',
    entryTo: '',
    visitors: createNonresidentVisitors(1),
    childrenUnder14: 0,
    parentConfirm: false,
    consent: false,
  });
  const [canScrollDown, setCanScrollDown] = useState(false);
  const scrollRef = useRef<HTMLDivElement>(null);
  const isNonresidentCustomer = residencyChoice === 'nonresident';
  const nonresidentMinDate = getNonresidentMinDate(nonresidentSettings.leadDays);
  const visitDateMin = isNonresidentCustomer ? nonresidentMinDate : getToday();

  useEffect(() => {
    if (!purchaseOpen || !purchaseItem) return;

    if (fixedVisitDate) {
      setVisitDate(fixedVisitDate);
      setTicketDate(fixedVisitDate);
    }
    if (fixedVisitTime) {
      setVisitTime(fixedVisitTime);
    }
  }, [fixedVisitDate, fixedVisitTime, purchaseItem, purchaseOpen]);

  useEffect(() => {
    if (!hasVisitTariffs) {
      setTicketTariff('');
      setAddTicket(false);
      return;
    }

    if (!tariffOptions.some((option) => option.id === ticketTariff)) {
      setTicketTariff(defaultTariffId);
    }
  }, [defaultTariffId, hasVisitTariffs, tariffOptions, ticketTariff]);

  useEffect(() => {
    setNonresidentApplication((current) => {
      if (current.visitors.length > 0) return current;

      return {
        ...current,
        visitors: createNonresidentVisitors(1),
      };
    });
  }, []);

  useEffect(() => {
    if (!isNonresidentCustomer) return;
    if (visitDate && isDateBefore(visitDate, nonresidentMinDate)) {
      setVisitDate('');
    }
    if (ticketDate && isDateBefore(ticketDate, nonresidentMinDate)) {
      setTicketDate('');
    }
  }, [isNonresidentCustomer, nonresidentMinDate, ticketDate, visitDate]);

  // Payment state
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [error, setError] = useState('');
  const [errorTitle, setErrorTitle] = useState('Ошибка');
  const [bookingId, setBookingId] = useState<string | null>(null);
  const [orderKey, setOrderKey] = useState<string | null>(null);

  const isCertificate = purchaseItem?.name.toLowerCase().includes('сертификат') ?? false;
  const isTicket = purchaseItem ? isTicketPurchase(purchaseItem.name, tariffOptions) : false;
  const mainTicketTariff = useMemo(
    () => purchaseItem && isTicket ? (purchaseItem.tariffId ?? getTicketTariffId(purchaseItem.name, tariffOptions)) : defaultTariffId,
    [purchaseItem, isTicket, tariffOptions, defaultTariffId]
  );
  const mainTicketLabel = purchaseItem?.tariffLabel || getTariffLabel(tariffOptions, mainTicketTariff);
  const mainTicketUsesFridayWeekendAllDay = tariffUsesFridayWeekendAllDay(tariffOptions, mainTicketTariff, weekdayPricing, weekendPricing);
  const useWeekendPricingForMainTicket = isTicket && (
    visitDate
      ? (
          isSpecialWeekendDate(visitDate, specialWeekendDates)
          || isWeekend(visitDate)
          || (isFriday(visitDate) && (mainTicketUsesFridayWeekendAllDay || isFridayWeekendTime(visitTime)))
        )
      : purchaseItem?.tariffPeriod === 'weekend'
  );
  const mainTicketSlot = useMemo(() => {
    if (!isTicket) return null;
    const pricing = useWeekendPricingForMainTicket ? weekendPricing : weekdayPricing;
    return findPricingSlot(pricing, mainTicketTariff, tariffOptions);
  }, [isTicket, mainTicketTariff, useWeekendPricingForMainTicket, weekendPricing, weekdayPricing, tariffOptions]);
  const mainTicketAvailableUntil = mainTicketSlot?.availableUntil
    || purchaseItem?.availableUntil
    || getTariffAvailableUntil(tariffOptions, mainTicketTariff, weekdayPricing, weekendPricing);
  const visitDateMax = earlierDate(mainTicketAvailableUntil, getMaxDate());
  const isGroupPromoTicket = isTicket && (isGroupPromoTariffLabel(mainTicketLabel) || isGroupPromoTariffId(tariffOptions, mainTicketTariff));
  const mainTicketNoticeLines = purchaseItem?.noticeLines?.length
    ? normalizeNoticeLines(purchaseItem.noticeLines)
    : (
        mainTicketSlot?.noticeLines?.length
          ? mainTicketSlot.noticeLines
          : getTariffNoticeLines(tariffOptions, mainTicketTariff, weekdayPricing, weekendPricing)
      );
  const mainTicketTimeWindow = purchaseItem?.purchaseTimeFrom || purchaseItem?.purchaseTimeTo
    ? { from: normalizeTimeValue(purchaseItem.purchaseTimeFrom), to: normalizeTimeValue(purchaseItem.purchaseTimeTo) }
    : (
        mainTicketSlot && (mainTicketSlot.purchaseTimeFrom || mainTicketSlot.purchaseTimeTo)
          ? { from: mainTicketSlot.purchaseTimeFrom || '', to: mainTicketSlot.purchaseTimeTo || '' }
          : getTariffTimeWindow(tariffOptions, mainTicketTariff, weekdayPricing, weekendPricing)
      );
  const mainTicketTimeWindowText = getTariffTimeWindowText(mainTicketTimeWindow);
  const mainTicketTimeWindowBlocked = isTicket && isTimeOutsideTariffWindow(visitTime, mainTicketTimeWindow);
  const ticketGuestCount = adults + children;
  const fallbackAdultPrice = useMemo(() => {
    const priceStr = purchaseItem?.price ?? '0';
    const num = parseInt(priceStr.replace(/\D/g, ''), 10);
    return isNaN(num) ? 0 : num;
  }, [purchaseItem]);
  const mainTicketAdultPrice = isTicket ? (mainTicketSlot?.adultPrice ?? fallbackAdultPrice) : fallbackAdultPrice;
  const effectiveMainTicketAdultPrice = mainTicketAdultPrice;
  const ticketUsesFridayWeekendAllDay = tariffUsesFridayWeekendAllDay(tariffOptions, ticketTariff, weekdayPricing, weekendPricing);

  const selectedTicketSlot = useMemo(() => {
    if (!addTicket || !ticketDate) return null;
    const useWeekendPricing = isSpecialWeekendDate(ticketDate, specialWeekendDates)
      || isWeekend(ticketDate)
      || (isFriday(ticketDate) && (ticketUsesFridayWeekendAllDay || isFridayWeekendTime(visitTime)));
    const pricing = useWeekendPricing ? weekendPricing : weekdayPricing;
    return findPricingSlot(pricing, ticketTariff, tariffOptions);
  }, [addTicket, ticketDate, ticketTariff, ticketUsesFridayWeekendAllDay, visitTime, specialWeekendDates, weekendPricing, weekdayPricing, tariffOptions]);
  const ticketAvailableUntil = selectedTicketSlot?.availableUntil
    || getTariffAvailableUntil(tariffOptions, ticketTariff, weekdayPricing, weekendPricing);
  const ticketDateMax = earlierDate(ticketAvailableUntil, getMaxDate());
  const selectedTicketNoticeLines = selectedTicketSlot?.noticeLines?.length
    ? selectedTicketSlot.noticeLines
    : getTariffNoticeLines(tariffOptions, ticketTariff, weekdayPricing, weekendPricing);
  const ticketTimeWindow = selectedTicketSlot && (selectedTicketSlot.purchaseTimeFrom || selectedTicketSlot.purchaseTimeTo)
    ? { from: selectedTicketSlot.purchaseTimeFrom || '', to: selectedTicketSlot.purchaseTimeTo || '' }
    : getTariffTimeWindow(tariffOptions, ticketTariff, weekdayPricing, weekendPricing);
  const ticketTimeWindowText = getTariffTimeWindowText(ticketTimeWindow);
  const ticketTimeWindowBlocked = Boolean(purchaseItem?.requiresVisitTicket || (purchaseItem ? isServicePurchase(purchaseItem.name) : false))
    && isTimeOutsideTariffWindow(visitTime, ticketTimeWindow);

  // Расчёт стоимости входного билета
  const ticketPrice = useMemo(() => {
    if (!addTicket || !ticketDate) return 0;
    return selectedTicketSlot?.adultPrice ?? 0;
  }, [addTicket, ticketDate, selectedTicketSlot]);

  // Стоимость детского билета
  const childPrice = useMemo(() => {
    if (isGroupPromoTicket) {
      return effectiveMainTicketAdultPrice;
    }
    if (isTicket) {
      return childUnder6Price > 0 ? childUnder6Price : (mainTicketSlot?.childPrice ?? 0);
    }
    const priceStr = purchaseItem?.childPrice ?? '0';
    const num = parseInt(priceStr.replace(/\D/g, ''), 10);
    return isNaN(num) ? 0 : num;
  }, [purchaseItem, isTicket, mainTicketSlot, childUnder6Price, isGroupPromoTicket, effectiveMainTicketAdultPrice]);
  const effectiveChildPrice = childPrice;

  // Общая стоимость услуги/билетов
  const servicePrice = useMemo(() => {
    // Для билетов умножаем на количество
    if (isTicket) {
      return effectiveMainTicketAdultPrice * adults + effectiveChildPrice * children;
    }
    return fallbackAdultPrice;
  }, [isTicket, adults, effectiveMainTicketAdultPrice, effectiveChildPrice, children, fallbackAdultPrice]);

  const totalPrice = servicePrice + ticketPrice;
  const isService = purchaseItem ? isServicePurchase(purchaseItem.name) : false;
  const requiresVisitTicket = Boolean(purchaseItem?.requiresVisitTicket || isService);
  const requiresVisitDate = !isCertificate && (isTicket || requiresVisitTicket);
  const hasChildPrice = !!purchaseItem?.childPrice;
  const displayPrice = ticketType === 'child' && hasChildPrice ? purchaseItem!.childPrice! : purchaseItem?.price ?? '';
  const mainTicketPeriodLabel = useWeekendPricingForMainTicket ? 'Выходные / Праздники' : 'Будни';
  const effectivePurchaseName = isTicket && visitDate
    ? `${mainTicketPeriodLabel} — ${mainTicketLabel}`
    : purchaseItem?.name ?? '';
  const requiredVisitTicketLabel = getTariffLabel(tariffOptions, ticketTariff) || ticketTariff || 'Входной билет';
  const mainTicketMorningEntryBlocked = isTicket && isMorningEntryRestrictionBlocked(visitDate, visitTime, mainTicketLabel || '', morningEntryRestriction);
  const visitTicketMorningEntryBlocked = requiresVisitTicket && isMorningEntryRestrictionBlocked(ticketDate, visitTime, requiredVisitTicketLabel, morningEntryRestriction);
  const mainTicketShouldShowMorningEntryNotice = isTicket
    && Boolean(morningEntryRestriction?.enabled)
    && visitDate === morningEntryRestriction?.date
    && isMorningEntryRestrictionTariff(mainTicketLabel || '', morningEntryRestriction);
  const visitTicketShouldShowMorningEntryNotice = requiresVisitTicket
    && Boolean(morningEntryRestriction?.enabled)
    && ticketDate === morningEntryRestriction?.date
    && isMorningEntryRestrictionTariff(requiredVisitTicketLabel, morningEntryRestriction);
  const checkoutLineItems = useMemo<CheckoutLineItem[]>(() => {
    if (!purchaseItem) return [];

    const lines = normalizeCheckoutLineItems(purchaseItem.lineItems);
    if (lines.length === 0) {
      if (isTicket) {
        if (adults > 0 && effectiveMainTicketAdultPrice > 0) {
          lines.push({
            name: ticketLineName(mainTicketLabel || 'Входной билет', 'adult'),
            price: effectiveMainTicketAdultPrice,
            quantity: adults,
            kind: 'adult_ticket',
          });
        }
        if (children > 0 && effectiveChildPrice > 0) {
          lines.push({
            name: ticketLineName(mainTicketLabel || 'Входной билет', 'child'),
            price: effectiveChildPrice,
            quantity: children,
            kind: 'child_ticket',
          });
        }
      } else if (purchaseItem.certificate) {
        lines.push({
          name: `Подарочный сертификат ${purchaseItem.certificate.amount.toLocaleString('ru-RU')} ₽`,
          price: purchaseItem.certificate.amount,
          quantity: 1,
          kind: 'certificate',
        });
      } else if (fallbackAdultPrice > 0) {
        lines.push({
          name: effectivePurchaseName || purchaseItem.name,
          price: fallbackAdultPrice,
          quantity: 1,
          duration: purchaseItem.duration,
          kind: isService ? 'service' : 'product',
        });
      }
    }

    if (requiresVisitTicket && ticketPrice > 0) {
      lines.push({
        name: ticketLineName(requiredVisitTicketLabel, 'adult'),
        price: ticketPrice,
        quantity: 1,
        kind: 'visit_ticket',
      });
    }

    return lines;
  }, [purchaseItem, isTicket, adults, children, effectiveMainTicketAdultPrice, effectiveChildPrice, mainTicketLabel, fallbackAdultPrice, effectivePurchaseName, isService, requiresVisitTicket, ticketPrice, requiredVisitTicketLabel]);

  useEffect(() => {
    if (!purchaseOpen || !requiresVisitTicket || !hasVisitTariffs) return;
    setAddTicket(true);
    if (visitDate && !ticketDate) {
      setTicketDate(visitDate);
    }
  }, [hasVisitTariffs, purchaseOpen, requiresVisitTicket, ticketDate, visitDate]);

  const setGroupPromoGuests = (nextAdults: number) => {
    const safeAdults = Math.min(3, Math.max(0, nextAdults));
    setAdults(safeAdults);
    setChildren(3 - safeAdults);
  };

  const decreaseTicketAdults = () => {
    if (isGroupPromoTicket) {
      setGroupPromoGuests(adults - 1);
      return;
    }
    setAdults(Math.max(1, adults - 1));
  };

  const increaseTicketAdults = () => {
    if (isGroupPromoTicket) {
      setGroupPromoGuests(adults + 1);
      return;
    }
    setAdults(adults + 1);
  };

  const decreaseTicketChildren = () => {
    if (isGroupPromoTicket) {
      setGroupPromoGuests(adults + 1);
      return;
    }
    setChildren(Math.max(0, children - 1));
  };

  const increaseTicketChildren = () => {
    if (isGroupPromoTicket) {
      setGroupPromoGuests(adults - 1);
      return;
    }
    setChildren(children + 1);
  };

  useEffect(() => {
    if (!isGroupPromoTicket) return;
    if (ticketGuestCount !== 3) {
      setAdults(3);
      setChildren(0);
    }
  }, [isGroupPromoTicket, ticketGuestCount, adults, children]);

  // Get duration based on tariff
  const getDuration = () => {
    if (isTicket) {
      const tariff = tariffOptions.find(t => t.id === mainTicketTariff);
      return tariff?.duration || 60;
    }
    return 60; // Default 60 min for services
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError('');
    setErrorTitle('Ошибка');
    setIsSubmitting(true);

    try {
      // Validate required fields
      if (requiresVisitDate && !visitDate) {
        throw new Error('Выберите дату посещения');
      }
      if (requiresVisitDate && isDateAfter(visitDate, mainTicketAvailableUntil)) {
        throw new Error(`Этот тариф доступен только по ${formatDateRu(mainTicketAvailableUntil)}`);
      }
      if (isTicket && mainTicketTimeWindowBlocked) {
        throw new Error(`Тариф «${mainTicketLabel}» можно приобрести только на время ${mainTicketTimeWindowText}`);
      }
      if (mainTicketMorningEntryBlocked) {
        throw new Error(morningEntryRestrictionNotice);
      }
      if (requiresVisitTicket && (!hasVisitTariffs || !addTicket || !ticketDate || ticketPrice <= 0)) {
        throw new Error('Для дополнительной услуги выберите тариф обязательного входного билета');
      }
      if (requiresVisitTicket && isDateAfter(ticketDate, ticketAvailableUntil)) {
        throw new Error(`Тариф входного билета доступен только по ${formatDateRu(ticketAvailableUntil)}`);
      }
      if (requiresVisitTicket && ticketTimeWindowBlocked) {
        throw new Error(`Тариф входного билета можно приобрести только на время ${ticketTimeWindowText}`);
      }
      if (visitTicketMorningEntryBlocked) {
        throw new Error(morningEntryRestrictionNotice);
      }
      if (isGroupPromoTicket && ticketGuestCount !== 3) {
        throw new Error('Акционный тариф доступен ровно на 3 гостей');
      }
      // Validate email
      if (email && !emailPattern.test(email)) {
        throw new Error('Введите корректный email');
      }
      // Validate phone
      const submitPhoneDigits = phone.replace(/\D/g, '');
      if (phone && submitPhoneDigits.length > 1 && submitPhoneDigits.length < 11) {
        throw new Error('Введите корректный номер телефона');
      }
      if (purchaseItem?.certificate && !isValidCertificateAmount(purchaseItem.certificate.amount)) {
        throw new Error('Сумма сертификата должна быть от 1 000 ₽ и кратна 500 ₽');
      }
      if (!residencyChoice) {
        throw new Error('Ответьте, вы из Зеленогорска или нет');
      }
      if (isNonresidentCustomer) {
        const nonresidentError = validateNonresidentApplication(nonresidentApplication, nonresidentSettings, nonresidentMinDate);
        if (nonresidentError) {
          throw new Error(nonresidentError);
        }
        if (requiresVisitDate && visitDate && isDateBefore(visitDate, nonresidentMinDate)) {
          throw new Error(`Дата посещения для иногородних должна быть не раньше ${nonresidentMinDate}`);
        }
        if (requiresVisitTicket && ticketDate && isDateBefore(ticketDate, nonresidentMinDate)) {
          throw new Error(`Дата входного билета для иногородних должна быть не раньше ${nonresidentMinDate}`);
        }
      }

      trackPurchaseFormSubmit();

      // Create order via WP checkout API and redirect to YooKassa
      const response = await fetch('/wp-json/termburg/v1/checkout/create', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          ...(localStorage.getItem('termburg_token') ? { Authorization: `Bearer ${localStorage.getItem('termburg_token')}` } : {}),
        },
        body: JSON.stringify({
          name: effectivePurchaseName,
          amount: totalPrice,
          quantity: isTicket ? ticketGuestCount : 1,
          adults: isTicket ? adults : undefined,
          children: isTicket ? children : undefined,
          email: email,
          phone: phone,
          customerName: name,
          requires_visit_ticket: requiresVisitTicket,
          visit_ticket_amount: ticketPrice,
          visit_ticket_date: ticketDate,
          visit_ticket_time: visitTime,
          visit_ticket_tariff: ticketTariff,
          visitDate: requiresVisitDate ? visitDate : undefined,
          visitTime: requiresVisitDate ? visitTime : undefined,
          nonresident_pass: isNonresidentCustomer ? buildNonresidentPayload(nonresidentApplication) : undefined,
          line_items: checkoutLineItems,
          ...(purchaseItem!.certificate && {
            cert_design: purchaseItem!.certificate.design,
            cert_occasion: purchaseItem!.certificate.occasion,
            cert_recipient: purchaseItem!.certificate.recipientName,
            cert_recipient_phone: purchaseItem!.certificate.recipientPhone,
            cert_wish: purchaseItem!.certificate.wish,
            cert_emoji: purchaseItem!.certificate.emoji,
            cert_color: purchaseItem!.certificate.color,
            cert_front_image: purchaseItem!.certificate.frontImage,
            cert_back_image: purchaseItem!.certificate.backImage,
          }),
        }),
      });

      const order = await response.json();

      if (!response.ok) {
        if (order.code === 'transaction_limit_reached') {
          setErrorTitle('Покупка временно недоступна');
        }
        throw new Error(order.error || 'Ошибка при создании заказа');
      }

      setBookingId(String(order.orderId));
      setOrderKey(String(order.orderKey || ''));
      savePendingCheckout({
        orderId: String(order.orderId),
        orderKey: String(order.orderKey || ''),
        email,
        name,
        phone,
        itemName: effectivePurchaseName,
        itemPrice: `${totalPrice.toLocaleString('ru-RU')} ₽`,
      });

      // Redirect to YooKassa payment page
      if (order.paymentUrl) {
        window.location.href = order.paymentUrl;
      } else {
        // If no payment URL, show success
        markPendingCheckoutConfirmed();
        if (!isAuthenticated) {
          setGeneratedPassword(generatePassword());
        }
        setStep('success');
      }
    } catch (err) {
      console.error('Booking error:', err);
      setError(err instanceof Error ? err.message : 'Произошла ошибка при оформлении заказа');
      setStep('error');
    } finally {
      setIsSubmitting(false);
    }
  };

  const handleRegister = async () => {
    if (isPaymentPreview) {
      setStep('register');
      return;
    }

    setIsRegistering(true);
    setRegisterError('');
    try {
      await register({
        email,
        password: generatedPassword,
        name,
        phone: phone || undefined,
        ...(bookingId && orderKey ? { orderId: bookingId, orderKey } : {}),
      });
      clearPendingCheckout();
      setStep('register');
    } catch (err) {
      setRegisterError(err instanceof Error ? err.message : 'Ошибка регистрации');
    } finally {
      setIsRegistering(false);
    }
  };

  const copyPassword = () => {
    navigator.clipboard.writeText(generatedPassword);
    setCopied(true);
    setTimeout(() => setCopied(false), 2000);
  };

  const handleClose = useCallback(() => {
    closeModal();
    setTimeout(() => {
      setStep('form');
      setName('');
      setPhone('');
      setEmail('');
      setRecipientName('');
      setVisitDate('');
      setVisitTime('12:00');
      setTicketType('adult');
      setAddTicket(false);
      setTicketDate('');
      setTicketTariff(defaultTariffId);
      setFridayTime('before18');
      setAdults(1);
      setChildren(0);
      setResidencyChoice(null);
      setNonresidentApplication({
        entryFrom: '',
        entryTo: '',
        visitors: createNonresidentVisitors(1),
        childrenUnder14: 0,
        parentConfirm: false,
        consent: false,
      });
      setGeneratedPassword('');
      setAccountHandledByCheckout(false);
      setShowPassword(false);
      setIsRegistering(false);
      setRegisterError('');
      setCopied(false);
      setError('');
      setErrorTitle('Ошибка');
      setBookingId(null);
      setOrderKey(null);
      setIsSubmitting(false);
      setEmailTouched(false);
      setPhoneTouched(false);
    }, 300);
  }, [closeModal, defaultTariffId]);

  // Pre-fill data for authenticated users
  useEffect(() => {
    if (purchaseOpen && user) {
      setName(user.name || '');
      setEmail(user.email || '');
      setPhone(user.phone || '');
    }
  }, [purchaseOpen, user]);

  // Frontend-only preview for reviewing the post-payment UX without creating an order.
  useEffect(() => {
    if (!purchaseOpen || !isPaymentPreview) return;

    setName('Анна Иванова');
    setPhone('+7 (999) 123-45-67');
    setEmail('anna@example.com');
    setGeneratedPassword('Tb7Kp9Rm4Wx2');
    setBookingId('12345');
    setStep(paymentPreview === 'registered' ? 'register' : 'success');
  }, [isPaymentPreview, paymentPreview, purchaseOpen]);

  // Restore the post-payment state after YooKassa returns to the storefront.
  useEffect(() => {
    if (!purchaseOpen || !paymentReturn || isPaymentPreview) return;

    let cancelled = false;
    const pending = getPendingCheckout();
    const params = new URLSearchParams({ key: paymentReturn.orderKey });

    setStep('processing');
    setBookingId(paymentReturn.orderId);
    setOrderKey(paymentReturn.orderKey);
    if (pending?.orderId === paymentReturn.orderId && pending.orderKey === paymentReturn.orderKey) {
      setName(pending.name);
      setPhone(pending.phone);
      setEmail(pending.email);
      setAccountHandledByCheckout(Boolean(pending.autoAccount));
    }

    if (paymentReturn.status === 'cancelled') {
      cleanPaymentReturnUrl();
      setErrorTitle('Оплата не завершена');
      setError('Вы вышли из оплаты. Заказ не оплачен, можно попробовать снова или выбрать другой способ.');
      setStep('error');
      return;
    }

    fetch(`/wp-json/termburg/v1/checkout/status/${encodeURIComponent(paymentReturn.orderId)}?${params}`)
      .then(async (response) => {
        const result = await response.json();
        if (!response.ok) {
          throw new Error(result.error || 'Не удалось проверить оплату');
        }
        if (result.status !== 'processing' && result.status !== 'completed') {
          throw new Error('Платеж пока не подтвержден. Если деньги списались, обновите страницу через несколько секунд.');
        }
        if (!cancelled) {
          markPendingCheckoutConfirmed();
          if (!isAuthenticated && !pending?.autoAccount) {
            setGeneratedPassword(generatePassword());
          } else {
            clearPendingCheckout();
          }
          cleanPaymentReturnUrl();
          setStep('success');
        }
      })
      .catch((statusError) => {
        if (!cancelled) {
          const message = statusError instanceof Error ? statusError.message : 'Не удалось проверить оплату';
          if (message.includes('Платеж пока')) {
            cleanPaymentReturnUrl();
            setErrorTitle('Оплата не завершена');
          } else {
            setErrorTitle('Ошибка');
          }
          setError(message);
          setStep('error');
        }
      });

    return () => {
      cancelled = true;
    };
  }, [isAuthenticated, isPaymentPreview, paymentReturn, purchaseOpen]);

  // Check if can scroll down
  const checkScroll = useCallback(() => {
    const el = scrollRef.current;
    if (el) {
      const hasMore = el.scrollHeight - el.scrollTop - el.clientHeight > 20;
      setCanScrollDown(hasMore);
    }
  }, []);

  useEffect(() => {
    checkScroll();
    const el = scrollRef.current;
    if (el) {
      el.addEventListener('scroll', checkScroll);
      window.addEventListener('resize', checkScroll);
      return () => {
        el.removeEventListener('scroll', checkScroll);
        window.removeEventListener('resize', checkScroll);
      };
    }
  }, [checkScroll, purchaseOpen, step, residencyChoice]);

  // Close on Escape
  useEffect(() => {
    if (!purchaseOpen) return;
    const handler = (e: KeyboardEvent) => {
      if (e.key === 'Escape') handleClose();
    };
    document.addEventListener('keydown', handler);
    return () => document.removeEventListener('keydown', handler);
  }, [purchaseOpen, handleClose]);

  if (!purchaseOpen || !purchaseItem) return null;

  return (
    <div
      className="fixed inset-0 z-[100] flex items-center justify-center p-4"
      role="dialog"
      aria-modal="true"
      aria-labelledby="purchase-title"
      onClick={handleClose}
    >
      <div className="absolute inset-0 bg-black/60 backdrop-blur-sm" />
      <div
        ref={scrollRef}
        className="relative w-full max-w-md max-h-[90vh] overflow-y-auto rounded-2xl bg-white shadow-2xl"
        onClick={(e) => e.stopPropagation()}
      >
        {/* Header */}
        <div className="sticky top-0 z-10 flex items-center justify-between border-b border-border bg-white px-6 py-4 rounded-t-2xl">
          <h2 id="purchase-title" className="font-heading text-xl font-bold text-text-primary">{modalText.title || 'Оформить заказ'}</h2>
          <button onClick={handleClose} className="rounded-lg p-1.5 hover:bg-surface-warm transition-colors" aria-label="Закрыть">
            <X className="h-5 w-5 text-text-secondary" />
          </button>
        </div>

        {step === 'form' && residencyChoice === null ? (
          <NonresidentChoicePanel
            settings={nonresidentSettings}
            onSelect={setResidencyChoice}
          />
        ) : step === 'form' ? (
          <form onSubmit={handleSubmit} className="p-6 space-y-5">
            {/* Выбранная услуга */}
            <div className="rounded-xl bg-background border border-border px-5 py-4">
              <p className="font-medium text-text-primary">{effectivePurchaseName}</p>
              <p className="mt-1 text-xl font-bold text-primary">
                {isTicket ? `${servicePrice.toLocaleString('ru-RU')} ₽` : displayPrice}
              </p>
              {(purchaseItem.name.includes('Будни') || purchaseItem.name.includes('Выходные')) && (
                <p className="mt-2 text-xs text-text-secondary/70">
                  {mainTicketUsesFridayWeekendAllDay
                    ? 'Пятница: для этого тарифа весь день действует тариф выходного дня'
                    : (pricingContent.fridayNote || 'Пятница: до 18:00 — тариф будней, после 18:00 — тариф выходных')}
                </p>
              )}
              {isTicket && visitDate && (
                <p className="mt-1 text-xs font-medium text-primary">
                  Тариф по выбранной дате: {useWeekendPricingForMainTicket ? 'выходной / праздничный' : 'будний'}
                </p>
              )}
              {isGroupPromoTicket && (
                <p className="mt-2 rounded-lg bg-amber-50 px-3 py-2 text-xs font-medium text-amber-800">
                  Акционный тариф рассчитан ровно на 3 гостей. Каждый гость считается по цене акции.
                </p>
              )}
              {mainTicketNoticeLines.map((line) => (
                <p key={line} className="mt-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-semibold text-red-700">
                  {line}
                </p>
              ))}
              {mainTicketTimeWindowBlocked && mainTicketTimeWindowText && (
                <p className="mt-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-semibold text-red-700">
                  Этот тариф можно приобрести только на время {mainTicketTimeWindowText}.
                </p>
              )}
              {mainTicketShouldShowMorningEntryNotice && (
                <p className="mt-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-medium text-amber-900">
                  {morningEntryRestrictionNotice}
                </p>
              )}
            </div>

            {/* Дата и время посещения */}
            {requiresVisitDate && (
            <div className="grid grid-cols-2 gap-3">
              <div>
                <label className="mb-1.5 flex items-center gap-1.5 text-sm font-medium text-text-secondary">
                  <Calendar className="w-4 h-4" />
                  {modalText.dateLabel || 'Дата посещения'}
                </label>
                <input
                  type="date"
                  required
                  value={visitDate}
                  onChange={(e) => setVisitDate(e.target.value)}
                  min={fixedVisitDate || visitDateMin}
                  max={fixedVisitDate || visitDateMax}
                  disabled={Boolean(fixedVisitDate)}
                  className="w-full rounded-xl border border-border bg-surface px-4 py-2.5 text-text-primary focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition-colors disabled:cursor-not-allowed disabled:opacity-80"
                />
                {mainTicketAvailableUntil && (
                  <p className="mt-1 text-xs font-medium text-amber-700">
                    Доступно по {formatDateRu(mainTicketAvailableUntil)}
                  </p>
                )}
              </div>
              <div>
                <label className="mb-1.5 flex items-center gap-1.5 text-sm font-medium text-text-secondary">
                  <Clock className="w-4 h-4" />
                  {modalText.timeLabel || 'Время'}
                </label>
                <input
                  type="time"
                  required
                  value={visitTime}
                  onChange={(e) => setVisitTime(e.target.value)}
                  min={(isTicket ? mainTicketTimeWindow.from : ticketTimeWindow.from) || undefined}
                  max={(isTicket ? mainTicketTimeWindow.to : ticketTimeWindow.to) || undefined}
                  disabled={Boolean(fixedVisitTime)}
                  className="w-full rounded-xl border border-border bg-surface px-4 py-2.5 text-text-primary focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition-colors disabled:cursor-not-allowed disabled:opacity-80"
                />
              </div>
            </div>
            )}

            {/* Выбор количества для билетов */}
            {isTicket && (
              <div className="space-y-4">
                {/* Взрослые */}
                <div className="flex items-center justify-between">
                  <div className="flex items-center gap-2">
                    <Users className="w-4 h-4 text-primary" />
                    <div>
                      <p className="text-sm font-medium text-text-primary">{modalText.adultsLabel || 'Взрослые'}</p>
                      <p className="text-xs text-text-secondary">
                        {effectiveMainTicketAdultPrice.toLocaleString('ru-RU')} ₽ / чел.
                      </p>
                    </div>
                  </div>
                  <div className="flex items-center gap-3">
                    <button
                      type="button"
                      onClick={decreaseTicketAdults}
                      disabled={isGroupPromoTicket ? adults <= 0 : adults <= 1}
                      className="w-8 h-8 rounded-lg border border-border flex items-center justify-center hover:bg-surface-warm disabled:opacity-40 disabled:cursor-not-allowed transition-colors"
                    >
                      <Minus className="w-4 h-4" />
                    </button>
                    <span className="w-8 text-center font-bold text-text-primary">{adults}</span>
                    <button
                      type="button"
                      onClick={increaseTicketAdults}
                      disabled={isGroupPromoTicket && adults >= 3}
                      className="w-8 h-8 rounded-lg border border-border flex items-center justify-center hover:bg-surface-warm transition-colors"
                    >
                      <Plus className="w-4 h-4" />
                    </button>
                  </div>
                </div>

                {/* Дети */}
                {childPrice > 0 && (
                  <div className="flex items-center justify-between">
                    <div className="flex items-center gap-2">
                      <Baby className="w-4 h-4 text-accent" />
                      <div>
                        <p className="text-sm font-medium text-text-primary">{modalText.childrenLabel || 'Дети до 6 лет'}</p>
                        <p className="text-xs text-text-secondary">
                          {effectiveChildPrice.toLocaleString('ru-RU')} ₽ / чел.
                          {isGroupPromoTicket ? ' по акции' : ''}
                        </p>
                      </div>
                    </div>
                    <div className="flex items-center gap-3">
                      <button
                        type="button"
                        onClick={decreaseTicketChildren}
                        disabled={children <= 0}
                        className="w-8 h-8 rounded-lg border border-border flex items-center justify-center hover:bg-surface-warm disabled:opacity-40 disabled:cursor-not-allowed transition-colors"
                      >
                        <Minus className="w-4 h-4" />
                      </button>
                      <span className="w-8 text-center font-bold text-text-primary">{children}</span>
                      <button
                        type="button"
                        onClick={increaseTicketChildren}
                        disabled={isGroupPromoTicket && children >= 3}
                        className="w-8 h-8 rounded-lg border border-border flex items-center justify-center hover:bg-surface-warm transition-colors"
                      >
                        <Plus className="w-4 h-4" />
                      </button>
                    </div>
                  </div>
                )}

                {isGroupPromoTicket ? (
                  <p className="rounded-lg bg-amber-50 px-3 py-2 text-xs font-medium text-amber-800">
                    В акции любые 3 гостя считаются по цене акции.
                  </p>
                ) : (
                  <p className="text-xs text-text-secondary/70">
                    {childNoteText}
                  </p>
                )}
              </div>
            )}

            {/* Добавить входной билет */}
            {requiresVisitTicket && hasVisitTariffs && (
              <div className="rounded-xl bg-amber-50 border border-amber-200/60 overflow-hidden">
                <label className="flex items-center gap-3 px-5 py-4">
                  <input
                    type="checkbox"
                    checked={addTicket}
                    disabled
                    className="h-4 w-4 rounded border-amber-300 text-primary focus:ring-primary/30 disabled:opacity-100"
                  />
                  <div className="flex items-center gap-1.5 flex-1">
                    <Ticket className="w-4 h-4 text-amber-600" />
                    <div>
                      <span className="block text-sm font-semibold text-amber-800">Входной билет обязателен</span>
                      <span className="block text-xs text-amber-700/80">Оплачивается отдельно. Можно выбрать тариф больше 1 часа.</span>
                    </div>
                  </div>
                  {addTicket && ticketPrice > 0 && (
                    <span className="text-sm font-bold text-primary">+{ticketPrice.toLocaleString('ru-RU')} ₽</span>
                  )}
                </label>

                {addTicket && (
                  <div className="px-5 pb-4 space-y-3 border-t border-amber-200/60 pt-3">
                    {visitTicketShouldShowMorningEntryNotice && (
                      <p className="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-medium text-amber-900">
                        {morningEntryRestrictionNotice}
                      </p>
                    )}
                    {/* Дата посещения */}
                    <div>
                      <label className="mb-1.5 flex items-center gap-1.5 text-xs font-medium text-amber-800">
                        <Calendar className="w-3.5 h-3.5" />
                        {modalText.dateLabel || 'Дата посещения'}
                      </label>
                      <input
                        type="date"
                        required
                        value={ticketDate}
                        onChange={(e) => setTicketDate(e.target.value)}
                        min={fixedVisitDate || visitDateMin}
                        max={fixedVisitDate || ticketDateMax}
                        disabled={Boolean(fixedVisitDate)}
                        className="w-full rounded-lg border border-amber-200 bg-white px-3 py-2 text-sm text-text-primary focus:border-primary focus:ring-1 focus:ring-primary/20 outline-none disabled:cursor-not-allowed disabled:opacity-80"
                      />
                      {ticketAvailableUntil && (
                        <p className="mt-1 text-xs font-medium text-amber-700">
                          Доступно по {formatDateRu(ticketAvailableUntil)}
                        </p>
                      )}
                    </div>

                    {/* Пятница: до/после 18:00 */}
                    {ticketDate && isFriday(ticketDate) && !isSpecialWeekendDate(ticketDate, specialWeekendDates) && !ticketUsesFridayWeekendAllDay && (
                      <div>
                        <label className="mb-1.5 flex items-center gap-1.5 text-xs font-medium text-amber-800">
                          <Clock className="w-3.5 h-3.5" />
                          Время посещения (пятница)
                        </label>
                        <div className="flex gap-2">
                          <button
                            type="button"
                            onClick={() => setFridayTime('before18')}
                            className={`flex-1 rounded-lg px-3 py-2 text-xs font-medium transition-all border ${
                              fridayTime === 'before18'
                                ? 'bg-primary text-white border-primary'
                                : 'bg-white border-amber-200 text-amber-800 hover:border-primary/30'
                            }`}
                          >
                          До 18:00
                            <span className="block text-[10px] opacity-70">тариф будней</span>
                          </button>
                          <button
                            type="button"
                            onClick={() => setFridayTime('after18')}
                            className={`flex-1 rounded-lg px-3 py-2 text-xs font-medium transition-all border ${
                              fridayTime === 'after18'
                                ? 'bg-primary text-white border-primary'
                                : 'bg-white border-amber-200 text-amber-800 hover:border-primary/30'
                            }`}
                          >
                          После 18:00
                            <span className="block text-[10px] opacity-70">тариф выходных</span>
                          </button>
                        </div>
                      </div>
                    )}

                    {/* Тариф */}
                    <div>
                      <label className="mb-1.5 flex items-center gap-1.5 text-xs font-medium text-amber-800">
                        <Clock className="w-3.5 h-3.5" />
                        Тариф
                      </label>
                      <div className="flex flex-wrap gap-1.5">
                        {tariffOptions.map((opt) => (
                          <button
                            key={opt.id}
                            type="button"
                            onClick={() => setTicketTariff(opt.id)}
                            className={`rounded-lg px-3 py-1.5 text-xs font-medium break-words transition-all border ${
                              ticketTariff === opt.id
                                ? 'bg-primary text-white border-primary'
                                : 'bg-white border-amber-200 text-amber-800 hover:border-primary/30'
                            }`}
                          >
                            {opt.label}
                          </button>
                        ))}
                      </div>
                      {selectedTicketNoticeLines.map((line) => (
                        <p key={line} className="mt-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-semibold text-red-700">
                          {line}
                        </p>
                      ))}
                      {ticketTimeWindowBlocked && ticketTimeWindowText && (
                        <p className="mt-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-semibold text-red-700">
                          Входной билет можно приобрести только на время {ticketTimeWindowText}.
                        </p>
                      )}
                    </div>
                  </div>
                )}
              </div>
            )}

            {/* Взрослый / Детский toggle (только для не-билетов) */}
            {hasChildPrice && !isTicket && (
              <div>
                <p className="mb-2 text-sm font-medium text-text-secondary">Тип билета</p>
                <div className="flex gap-2">
                  <button
                    type="button"
                    onClick={() => setTicketType('adult')}
                    className={`flex-1 flex items-center justify-center gap-2 rounded-xl px-4 py-3 text-sm font-medium transition-all duration-200 border ${
                      ticketType === 'adult'
                        ? 'bg-primary text-white border-primary shadow-md shadow-primary/20'
                        : 'bg-surface border-border text-text-secondary hover:text-text-primary hover:border-primary/30'
                    }`}
                  >
                    <Users className="w-4 h-4" />
                    Взрослый
                    <span className={`text-xs ${ticketType === 'adult' ? 'text-white/80' : 'text-text-secondary'}`}>
                      {purchaseItem.price}
                    </span>
                  </button>
                  <button
                    type="button"
                    onClick={() => setTicketType('child')}
                    className={`flex-1 flex items-center justify-center gap-2 rounded-xl px-4 py-3 text-sm font-medium transition-all duration-200 border ${
                      ticketType === 'child'
                        ? 'bg-accent text-white border-accent shadow-md shadow-accent/20'
                        : 'bg-surface border-border text-text-secondary hover:text-text-primary hover:border-accent/30'
                    }`}
                  >
                    <Baby className="w-4 h-4" />
                    Детский
                    <span className={`text-xs ${ticketType === 'child' ? 'text-white/80' : 'text-text-secondary'}`}>
                      {purchaseItem.childPrice}
                    </span>
                  </button>
                </div>
                <p className="mt-1.5 text-xs text-text-secondary/70">
                  {childNoteText}
                </p>
              </div>
            )}

            {/* Имя получателя (для сертификатов без мета) */}
            {isCertificate && !purchaseItem?.certificate && (
              <div>
                <label className="mb-1.5 block text-sm font-medium text-text-secondary">
                  Имя получателя сертификата
                </label>
                <input
                  type="text"
                  value={recipientName}
                  onChange={(e) => setRecipientName(e.target.value)}
                  placeholder="Кому дарите?"
                  className="w-full rounded-xl border border-border bg-surface px-4 py-2.5 text-text-primary placeholder:text-text-secondary/50 focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition-colors"
                />
                <p className="mt-1 text-xs text-text-secondary/70">
                  Будет указано на сертификате. Оставьте пустым, если не нужно.
                </p>
              </div>
            )}

            {/* Превью конфигурации сертификата */}
            {isCertificate && purchaseItem?.certificate && (
              <div className="rounded-xl bg-primary/5 border border-primary/20 p-4 space-y-1 text-sm">
                <p className="font-semibold text-text-primary mb-1">Ваш сертификат:</p>
                <p className="text-text-secondary">Повод: <span className="text-text-primary">{purchaseItem.certificate.occasion}</span></p>
                {purchaseItem.certificate.recipientName && (
                  <p className="text-text-secondary">Получатель: <span className="text-text-primary">{purchaseItem.certificate.recipientName}</span></p>
                )}
                {purchaseItem.certificate.recipientPhone && (
                  <p className="text-text-secondary">Телефон: <span className="text-text-primary">{purchaseItem.certificate.recipientPhone}</span></p>
                )}
                {purchaseItem.certificate.wish && (
                  <p className="text-text-secondary">Пожелание: <span className="text-text-primary italic">«{purchaseItem.certificate.wish}»</span></p>
                )}
                <p className="text-xs text-text-secondary/70 mt-2">PDF будет отправлен на ваш email после оплаты.</p>
              </div>
            )}

            {isNonresidentCustomer && (
              <NonresidentApplicationFields
                settings={nonresidentSettings}
                state={nonresidentApplication}
                minEntryDate={nonresidentMinDate}
                onChange={setNonresidentApplication}
              />
            )}

            {/* Контактные данные */}
            <div className="space-y-3">
              <div>
                <label className="mb-1.5 block text-sm font-medium text-text-secondary">{modalText.nameLabel || 'Ваше имя'}</label>
                <input
                  type="text"
                  required
                  value={name}
                  onChange={(e) => setName(e.target.value)}
                  placeholder={modalText.namePlaceholder || 'Ваше имя'}
                  className="w-full rounded-xl border border-border bg-surface px-4 py-2.5 text-text-primary placeholder:text-text-secondary/50 focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition-colors"
                />
              </div>
              <div>
                <label className="mb-1.5 block text-sm font-medium text-text-secondary">{modalText.phoneLabel || 'Телефон'}</label>
                <input
                  type="tel"
                  required
                  value={phone}
                  onChange={(e) => handlePhoneChange(e.target.value)}
                  onBlur={() => setPhoneTouched(true)}
                  placeholder={modalText.phonePlaceholder || '+7 (___) ___-__-__'}
                  className={`w-full rounded-xl border bg-surface px-4 py-2.5 text-text-primary placeholder:text-text-secondary/50 focus:ring-2 outline-none transition-colors ${
                    phoneError ? 'border-red-400 focus:border-red-400 focus:ring-red-200' : 'border-border focus:border-primary focus:ring-primary/20'
                  }`}
                />
                {phoneError && (
                  <p className="mt-1 text-xs text-red-500">{phoneError}</p>
                )}
              </div>
              <div>
                <label className="mb-1.5 block text-sm font-medium text-text-secondary">{modalText.emailLabel || 'Email'}</label>
                <input
                  type="email"
                  required
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                  onBlur={() => setEmailTouched(true)}
                  placeholder={modalText.emailPlaceholder || 'your@email.com'}
                  className={`w-full rounded-xl border bg-surface px-4 py-2.5 text-text-primary placeholder:text-text-secondary/50 focus:ring-2 outline-none transition-colors ${
                    emailError ? 'border-red-400 focus:border-red-400 focus:ring-red-200' : 'border-border focus:border-primary focus:ring-primary/20'
                  }`}
                />
                {emailError && (
                  <p className="mt-1 text-xs text-red-500">{emailError}</p>
                )}
              </div>
            </div>

            {/* Итого */}
            {addTicket && ticketPrice > 0 && (
              <div className="rounded-xl bg-surface border border-border px-5 py-4">
                <div className="flex items-center justify-between text-sm text-text-secondary mb-1">
                  <span>Услуга:</span>
                  <span>{servicePrice.toLocaleString('ru-RU')} ₽</span>
                </div>
                <div className="flex items-center justify-between text-sm text-text-secondary mb-2">
                  <span>Входной билет:</span>
                  <span>{ticketPrice.toLocaleString('ru-RU')} ₽</span>
                </div>
                <div className="flex items-center justify-between pt-2 border-t border-border">
                  <span className="font-semibold text-text-primary">Итого:</span>
                  <span className="text-xl font-bold text-primary">{totalPrice.toLocaleString('ru-RU')} ₽</span>
                </div>
              </div>
            )}

            {/* Auth notice */}
            {!isAuthenticated && (
              <div className="rounded-xl bg-blue-50 border border-blue-200/60 px-4 py-3">
                <p className="text-sm text-blue-800">
                  {modalText.authNotice || 'После оплаты вы сможете создать личный кабинет для отслеживания заказов.'}
                </p>
              </div>
            )}

            <LegalConsents />
            <button
              type="submit"
              disabled={isSubmitting || mainTicketMorningEntryBlocked || visitTicketMorningEntryBlocked || mainTicketTimeWindowBlocked || ticketTimeWindowBlocked}
              className="w-full rounded-xl bg-primary px-6 py-3.5 text-base font-semibold text-white transition-colors hover:bg-primary-light active:brightness-90 disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2"
            >
              {isSubmitting ? (
                <>
                  <Loader2 className="h-5 w-5 animate-spin" />
                  {modalText.processingLabel || 'Оформляем...'}
                </>
              ) : (
                <>
                  <CreditCard className="h-5 w-5" />
                  {modalText.submitPrefix || 'Оплатить —'} {(isTicket ? servicePrice : (addTicket && ticketPrice > 0 ? totalPrice : servicePrice)).toLocaleString('ru-RU')} ₽
                </>
              )}
            </button>
          </form>
        ) : step === 'processing' ? (
          <div className="p-8 text-center">
            <div className="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-primary/10">
              <Loader2 className="h-8 w-8 animate-spin text-primary" />
            </div>
            <h3 className="mb-2 font-heading text-xl font-bold text-text-primary">Проверяем оплату</h3>
            <p className="text-text-secondary">
              Подождите несколько секунд, пока мы получим подтверждение платежа.
            </p>
          </div>
        ) : step === 'error' ? (
          <div className="p-8 text-center">
            <div className="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-red-100">
              <AlertCircle className="h-8 w-8 text-red-500" />
            </div>
            <h3 className="mb-2 font-heading text-xl font-bold text-text-primary">{errorTitle}</h3>
            <p className="mb-6 text-text-secondary">{error}</p>
            <div className="space-y-3">
              <button
                onClick={() => setStep('form')}
                className="w-full rounded-xl bg-primary px-6 py-3 text-base font-semibold text-white transition-colors hover:bg-primary-light"
              >
                Попробовать снова
              </button>
              <p className="text-sm text-text-secondary">
                Или позвоните: <a href="tel:+79091674746" className="text-primary hover:underline">+7 (909) 167-47-46</a>
              </p>
            </div>
          </div>
        ) : step === 'success' ? (
          <div className="p-8 text-center">
            <div className="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-success/10">
              <CheckCircle className="h-8 w-8 text-success" />
            </div>
            <h3 className="mb-2 font-heading text-xl font-bold text-text-primary">Заказ оформлен!</h3>
            <p className="mb-6 text-text-secondary">
              Оплата прошла успешно. Информация о заказе отправлена на ваш email.
            </p>
            {/* Registration offer for non-authenticated users */}
            {accountHandledByCheckout && !isPaymentPreview && (
              <div className="mb-6 rounded-xl bg-primary/5 border border-primary/20 p-4 text-left">
                <div className="flex items-center gap-2 mb-2">
                  <UserPlus className="h-5 w-5 text-primary" />
                  <h4 className="font-semibold text-text-primary">Личный кабинет создан</h4>
                </div>
                <p className="text-sm text-text-secondary">
                  Доступ к личному кабинету и ссылка для отмены заказа отправлены на указанный email.
                </p>
              </div>
            )}

            {(!isAuthenticated || isPaymentPreview) && !accountHandledByCheckout && (
              <div className="mb-6 rounded-xl bg-primary/5 border border-primary/20 p-4 text-left">
                <div className="flex items-center gap-2 mb-2">
                  <UserPlus className="h-5 w-5 text-primary" />
                  <h4 className="font-semibold text-text-primary">Создать личный кабинет?</h4>
                </div>
                <p className="text-sm text-text-secondary mb-3">
                  Отслеживайте заказы, копите бонусы и получайте скидки постоянного клиента.
                </p>

                {/* Show generated password */}
                <div className="mb-3">
                  <p className="text-xs text-text-secondary mb-1">Ваш пароль для входа:</p>
                  <div className="flex items-center gap-2">
                    <div className="flex-1 rounded-lg bg-white border border-border px-3 py-2 font-mono text-sm">
                      {showPassword ? generatedPassword : '••••••••••••'}
                    </div>
                    <button
                      type="button"
                      onClick={() => setShowPassword(!showPassword)}
                      className="p-2 rounded-lg hover:bg-surface-warm transition-colors"
                      title={showPassword ? 'Скрыть' : 'Показать'}
                    >
                      {showPassword ? <EyeOff className="h-4 w-4" /> : <Eye className="h-4 w-4" />}
                    </button>
                    <button
                      type="button"
                      onClick={copyPassword}
                      className="p-2 rounded-lg hover:bg-surface-warm transition-colors"
                      title="Скопировать"
                    >
                      {copied ? <Check className="h-4 w-4 text-success" /> : <Copy className="h-4 w-4" />}
                    </button>
                  </div>
                </div>

                {registerError && (
                  <p className="text-sm text-red-500 mb-3">{registerError}</p>
                )}

                <button
                  type="button"
                  onClick={handleRegister}
                  disabled={isRegistering}
                  className="w-full rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-primary-light disabled:opacity-50 flex items-center justify-center gap-2"
                >
                  {isRegistering && <Loader2 className="h-4 w-4 animate-spin" />}
                  Создать аккаунт
                </button>
              </div>
            )}

            <div>
              <button
                onClick={handleClose}
                className="w-full rounded-xl bg-primary px-6 py-3 text-base font-semibold text-white transition-colors hover:bg-primary-light"
              >
                Закрыть
              </button>
            </div>
          </div>
        ) : (
          /* Registration success */
          <div className="p-8 text-center">
            <div className="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-success/10">
              <UserPlus className="h-8 w-8 text-success" />
            </div>
            <h3 className="mb-2 font-heading text-xl font-bold text-text-primary">Аккаунт создан!</h3>
            <p className="mb-4 text-text-secondary">
              Теперь вы можете копить бонусы и получать скидки.
            </p>
            <div className="mb-6 rounded-xl bg-background border border-border p-4 text-left">
              <p className="text-sm text-text-secondary mb-1">Ваши данные для входа:</p>
              <p className="text-sm"><strong>Email:</strong> {email}</p>
              <p className="text-sm"><strong>Пароль:</strong> {generatedPassword}</p>
              <p className="mt-2 text-xs text-text-secondary">
                Сохраните пароль. Вы можете изменить его в личном кабинете.
              </p>
            </div>
            <button
              onClick={handleClose}
              className="w-full rounded-xl bg-primary px-6 py-3 text-base font-semibold text-white transition-colors hover:bg-primary-light"
            >
              Перейти в личный кабинет
            </button>
          </div>
        )}

        {/* Scroll indicator */}
        {canScrollDown && (
          <div className="sticky bottom-0 left-0 right-0 pointer-events-none">
            <div className="h-16 bg-gradient-to-t from-white via-white/80 to-transparent" />
            <div className="absolute bottom-2 left-1/2 -translate-x-1/2 animate-bounce">
              <ChevronDown className="w-5 h-5 text-primary/60" />
            </div>
          </div>
        )}
      </div>
    </div>
  );
}
