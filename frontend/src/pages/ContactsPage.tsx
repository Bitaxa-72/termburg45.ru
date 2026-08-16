import { useState, type ReactElement } from 'react';
import {
  Phone, MapPin, Train, Car, Bus, Mail, Clock,
  Handshake, Building2, Megaphone, Camera, PackageOpen, Send,
  Briefcase, Heart, ExternalLink, Upload,
} from 'lucide-react';
import PageLayout from '@/components/layout/PageLayout';
import PageHero from '@/components/shared/PageHero';
import Section from '@/components/ui/Section';
import { contactInfo as fallbackContact, type RouteDirection } from '@/data/contacts';
import { useSettings, useContactsContent } from '@/hooks/useWordPressData';
import { usePageContent } from '@/hooks/useWordPressData';
import WPContentBlocks from '@/components/shared/WPContentBlocks'; /* WP_PAGE_CONTENT_HOOK */
import LegalConsents from '@/components/shared/LegalConsents';

const routeIcons: Record<RouteDirection['icon'], typeof Train> = {
  metro: Train,
  car: Car,
  bus: Bus,
};

const routeRtt: Record<RouteDirection['icon'], string> = {
  metro: 'mt',
  car: 'auto',
  bus: 'mt',
};

const YANDEX_MAP_EMBED_URL = 'https://yandex.ru/map-widget/v1/?um=constructor%3Aa5ff26733b9167607ea3603e7b5de084c83d18be6dfd491dacfa02efa516fffa&source=constructor';
const CONTACT_MAP_LINKS = [
  {
    label: 'В Яндекс Картах',
    href: 'https://yandex.ru/maps/20088/zelenogorsk/?ll=94.563038%2C56.104812&mode=whatshere&whatshere%5Bpoint%5D=94.563039%2C56.104814&whatshere%5Bzoom%5D=17.565704&z=17',
  },
  {
    label: 'В 2GIS',
    href: 'https://2gis.ru/krasnoyarsk/firm/70000001110293851',
  },
];

const fallbackPartnerDirections = [
  { icon: Building2, title: 'Корпоративные мероприятия', description: 'Тимбилдинги, корпоративы, праздники' },
  { icon: Megaphone, title: 'Партнёрские программы', description: 'Кросс-маркетинг, совместные акции' },
  { icon: Camera, title: 'Аренда пространств', description: 'Фотосъёмки, мастер-классы, презентации' },
  { icon: PackageOpen, title: 'Поставщикам', description: 'Банные аксессуары, косметика, продукты' },
];

const partnerIconMap: Record<string, typeof Building2> = {
  building: Building2,
  megaphone: Megaphone,
  camera: Camera,
  package: PackageOpen,
};

const socialIcons: Record<string, ReactElement> = {
  vk: <svg className="w-5 h-5" viewBox="0 0 24 24" fill="currentColor"><path d="M15.684 0H8.316C1.592 0 0 1.592 0 8.316v7.368C0 22.408 1.592 24 8.316 24h7.368C22.408 24 24 22.408 24 15.684V8.316C24 1.592 22.408 0 15.684 0zm3.692 17.123h-1.744c-.66 0-.862-.525-2.049-1.714-1.033-1.01-1.49-1.135-1.744-1.135-.356 0-.458.102-.458.593v1.575c0 .424-.136.678-1.253.678-1.846 0-3.896-1.118-5.335-3.202C4.624 10.857 4 8.684 4 8.26c0-.254.102-.491.593-.491h1.744c.44 0 .61.203.78.678.847 2.49 2.27 4.675 2.861 4.675.22 0 .322-.102.322-.66V9.87c-.068-1.186-.695-1.287-.695-1.71 0-.203.17-.407.44-.407h2.744c.372 0 .508.203.508.643v3.473c0 .372.17.508.271.508.22 0 .407-.136.813-.542 1.254-1.406 2.151-3.574 2.151-3.574.119-.254.322-.491.762-.491h1.744c.525 0 .644.27.525.643-.22 1.017-2.354 4.031-2.354 4.031-.186.305-.254.44 0 .78.186.254.796.779 1.203 1.253.745.847 1.32 1.558 1.473 2.049.17.475-.085.72-.576.72z"/></svg>,
  max: <svg className="w-5 h-5" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm3 13h-2v-4l-1.5 2.5L10 11v4H8V9h2l2 3 2-3h2v6z"/></svg>,
};

export default function ContactsPage() {
  // WP-редактируемый контент из ACF (см. WP-админ → Контент страниц).
  // Если в админке для slug «contacts» добавлены блоки — они показываются после PageHero.
  const { data: pageContent } = usePageContent('contacts');
  const { data: contactsContent } = useContactsContent();

  const [partnerForm, setPartnerForm] = useState({ company: '', name: '', email: '', message: '' });
  const [partnerSubmitted, setPartnerSubmitted] = useState(false);
  const [resumeSubmitted, setResumeSubmitted] = useState(false);
  const [resumeFile, setResumeFile] = useState<File | null>(null);

  // WordPress settings with fallback
  const { data: settings } = useSettings();

  // Contact info from WordPress or fallback
  const contactInfo = {
    phone: contactsContent.contactInfo?.phone || settings.phone || fallbackContact.phone,
    email: contactsContent.contactInfo?.email || settings.email || fallbackContact.email,
    address: contactsContent.contactInfo?.address || settings.address || fallbackContact.address,
    metro: contactsContent.contactInfo?.metro || settings.metro || fallbackContact.metro,
    workingHours: contactsContent.contactInfo?.workingHours || settings.workingHours || fallbackContact.workingHours,
    howToGet: contactsContent.howToGet?.length ? contactsContent.howToGet : fallbackContact.howToGet,
  };

  const partnerDirections = contactsContent.partnerDirections?.length
    ? contactsContent.partnerDirections.map((dir) => ({
        ...dir,
        icon: partnerIconMap[dir.icon] || Building2,
      }))
    : fallbackPartnerDirections;
  const mapQuery = encodeURIComponent(contactInfo.address || 'Термбург Зеленогорск');

  const socialLinks = (contactsContent.socialLinks?.length
    ? contactsContent.socialLinks
    : [
        { label: 'VK', url: settings.socialLinks?.vk || fallbackContact.social.vk, type: 'vk' },
        { label: 'Max', url: settings.socialLinks?.max || fallbackContact.social.max, type: 'max' },
      ])
    .filter((link) => link.url)
    .map((link) => ({
      name: link.label,
      href: link.url,
      icon: socialIcons[link.type || ''] || <ExternalLink className="w-5 h-5" />,
    }));

  const [partnerLoading, setPartnerLoading] = useState(false);
  const handlePartnerSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setPartnerLoading(true);
    try {
      await fetch('/wp-json/termburg/v1/partner-inquiry', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(partnerForm),
      });
    } catch {}
    setPartnerLoading(false);
    setPartnerSubmitted(true);
  };

  return (
    <PageLayout title="Контакты" description="Контактная информация термального комплекса Термбург. Адрес, телефон, email и схема проезда.">
      <PageHero
        title={contactsContent.heroTitle || 'Контакты'}
        backgroundImage="/images/heroes/contacts.webp"
      />
      {pageContent?.blocks?.length > 0 && <WPContentBlocks blocks={pageContent.blocks} />}

      {/* Contact info + map */}
      <Section>
        <div className="grid lg:grid-cols-2 gap-12">
          {/* Left: Contact info */}
          <div className="space-y-8">
            <div className="flex items-start gap-4">
              <div className="w-12 h-12 rounded-full bg-primary/10 flex items-center justify-center flex-shrink-0">
                <Phone className="w-6 h-6 text-primary" />
              </div>
              <div>
                <p className="text-sm text-text-secondary mb-1">Телефон</p>
                <a
                  href={`tel:${contactInfo.phone.replace(/[\s()-]/g, '')}`}
                  className="text-2xl font-bold text-text-primary hover:text-primary transition-colors"
                >
                  {contactInfo.phone}
                </a>
              </div>
            </div>

            <div className="flex items-start gap-4">
              <div className="w-12 h-12 rounded-full bg-primary/10 flex items-center justify-center flex-shrink-0">
                <MapPin className="w-6 h-6 text-primary" />
              </div>
              <div>
                <p className="text-sm text-text-secondary mb-1">Адрес</p>
                <p className="text-lg font-medium text-text-primary">{contactInfo.address}</p>
              </div>
            </div>

            {contactInfo.metro && (
              <div className="flex items-start gap-4">
                <div className="w-12 h-12 rounded-full bg-primary/10 flex items-center justify-center flex-shrink-0">
                  <Train className="w-6 h-6 text-primary" />
                </div>
                <div>
                  <p className="text-sm text-text-secondary mb-1">Метро</p>
                  <p className="text-lg font-medium text-text-primary">{contactInfo.metro}</p>
                </div>
              </div>
            )}

            <div className="flex items-start gap-4">
              <div className="w-12 h-12 rounded-full bg-primary/10 flex items-center justify-center flex-shrink-0">
                <Mail className="w-6 h-6 text-primary" />
              </div>
              <div>
                <p className="text-sm text-text-secondary mb-1">Email</p>
                <a
                  href={`mailto:${contactInfo.email}`}
                  className="text-lg font-medium text-primary hover:text-primary-light transition-colors"
                >
                  {contactInfo.email}
                </a>
              </div>
            </div>

            <div className="flex items-start gap-4">
              <div className="w-12 h-12 rounded-full bg-primary/10 flex items-center justify-center flex-shrink-0">
                <Clock className="w-6 h-6 text-primary" />
              </div>
              <div>
                <p className="text-sm text-text-secondary mb-1">Часы работы</p>
                <p className="text-lg font-medium text-text-primary">{contactInfo.workingHours}</p>
              </div>
            </div>

            <div className="contacts-page__map-links">
              {CONTACT_MAP_LINKS.map((link) => (
                <a
                  key={link.href}
                  href={link.href}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="contacts-page__map-link"
                >
                  <ExternalLink className="contacts-page__map-link-icon" />
                  {link.label}
                </a>
              ))}
            </div>

            <div className="pt-4 border-t border-border">
              <p className="text-sm text-text-secondary mb-4">{contactsContent.socialTitle || 'Мы в социальных сетях'}</p>
              <div className="flex gap-4">
                {socialLinks.map((link) => (
                  <a
                    key={link.name}
                    href={link.href}
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label={link.name}
                    className="w-12 h-12 rounded-full bg-surface-warm flex items-center justify-center text-text-secondary hover:bg-primary hover:text-background transition-all duration-300"
                  >
                    {link.icon}
                  </a>
                ))}
              </div>
            </div>
          </div>

          {/* Right: Yandex Map */}
          <div className="flex flex-col gap-6">
            <div className="w-full h-80 lg:h-full min-h-[400px] rounded-2xl overflow-hidden border border-border/50">
              <iframe
                src={contactsContent.mapEmbedUrl || YANDEX_MAP_EMBED_URL}
                width="100%"
                height="100%"
                style={{ border: 0 }}
                allowFullScreen
                title="Термбург на карте"
                loading="lazy"
              />
            </div>
          </div>
        </div>
      </Section>

      {/* How to get — structured routes */}
      <Section title="Как добраться" warm>
        <div className="grid gap-6 md:grid-cols-3">
          {contactInfo.howToGet.map((route) => {
            const Icon = routeIcons[route.icon];
            return (
              <div
                key={route.id}
                className="rounded-2xl bg-surface border border-border/50 p-6 hover:border-primary/20 transition-all"
              >
                {/* Header */}
                <div className="flex items-center gap-3 mb-5">
                  <div className="w-10 h-10 rounded-full bg-primary/10 flex items-center justify-center flex-shrink-0">
                    <Icon className="w-5 h-5 text-primary" />
                  </div>
                  <h3 className="text-lg font-bold text-text-primary">{route.title}</h3>
                </div>

                {/* Steps */}
                <ol className="space-y-3">
                  {route.steps.map((step) => (
                    <li key={step.number} className="flex items-start gap-3">
                      <span className="flex-shrink-0 w-7 h-7 rounded-full bg-primary/10 text-primary text-xs font-bold flex items-center justify-center mt-0.5">
                        {step.number}
                      </span>
                      <div className="flex-1">
                        <p className="text-sm text-text-primary leading-relaxed">{step.text}</p>
                        {step.image && (
                          <img
                            src={step.image}
                            alt={`Шаг ${step.number}`}
                            className="mt-2 rounded-lg w-full h-32 object-cover"
                            loading="lazy"
                          />
                        )}
                      </div>
                    </li>
                  ))}
                </ol>

                {/* Yandex Maps route button */}
                <a
                  href={`https://yandex.ru/maps/?text=${mapQuery}&rtt=${routeRtt[route.icon]}`}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="mt-5 w-full inline-flex items-center justify-center gap-2 rounded-xl bg-primary/10 px-4 py-2.5 text-sm font-semibold text-primary hover:bg-primary hover:text-white transition-all duration-300"
                >
                  <ExternalLink className="w-4 h-4" />
                  Построить маршрут
                </a>
              </div>
            );
          })}
        </div>
      </Section>

      {/* Сотрудничество */}
      <Section id="partners" title={contactsContent.partnersTitle || 'Сотрудничество'} subtitle={contactsContent.partnersSubtitle || 'Открыты для партнёрства и совместных проектов'}>
        <div className="grid lg:grid-cols-2 gap-8 lg:gap-12">
          {/* Left — направления */}
          <div className="grid gap-4 sm:grid-cols-2 content-start">
            {partnerDirections.map((dir) => (
              <div
                key={dir.title}
                className="rounded-2xl bg-surface border border-border/50 p-5 hover:border-primary/30 transition-all duration-300"
              >
                <div className="w-12 h-12 rounded-xl bg-primary/10 flex items-center justify-center mb-3">
                  <dir.icon className="w-6 h-6 text-primary" />
                </div>
                <h3 className="text-sm font-bold text-text-primary mb-1">{dir.title}</h3>
                <p className="text-xs text-text-secondary">{dir.description}</p>
              </div>
            ))}
          </div>

          {/* Right — форма */}
          <div>
            {partnerSubmitted ? (
              <div className="rounded-2xl bg-surface border border-primary/30 p-10 text-center">
                <Handshake className="mx-auto mb-4 h-12 w-12 text-primary" />
                <h3 className="text-xl font-bold text-text-primary mb-2">Заявка отправлена!</h3>
                <p className="text-text-secondary">Мы свяжемся с вами в ближайшее время.</p>
              </div>
            ) : (
              <form onSubmit={handlePartnerSubmit} className="rounded-2xl bg-surface border border-border/50 p-8 space-y-5">
                <div className="grid gap-5 sm:grid-cols-2">
                  <div>
                    <label className="block text-sm font-medium text-text-primary mb-1.5">Компания</label>
                    <input
                      type="text"
                      required
                      value={partnerForm.company}
                      onChange={(e) => setPartnerForm({ ...partnerForm, company: e.target.value })}
                      placeholder="ООО «Название»"
                      className="w-full rounded-xl bg-background border border-border/50 px-4 py-3 text-sm text-text-primary placeholder:text-text-secondary/50 focus:border-primary focus:outline-none transition-colors"
                    />
                  </div>
                  <div>
                    <label className="block text-sm font-medium text-text-primary mb-1.5">Ваше имя</label>
                    <input
                      type="text"
                      required
                      value={partnerForm.name}
                      onChange={(e) => setPartnerForm({ ...partnerForm, name: e.target.value })}
                      placeholder="Иван Иванов"
                      className="w-full rounded-xl bg-background border border-border/50 px-4 py-3 text-sm text-text-primary placeholder:text-text-secondary/50 focus:border-primary focus:outline-none transition-colors"
                    />
                  </div>
                </div>
                <div>
                  <label className="block text-sm font-medium text-text-primary mb-1.5">Email</label>
                  <input
                    type="email"
                    required
                    value={partnerForm.email}
                    onChange={(e) => setPartnerForm({ ...partnerForm, email: e.target.value })}
                    placeholder="ivan@company.ru"
                    className="w-full rounded-xl bg-background border border-border/50 px-4 py-3 text-sm text-text-primary placeholder:text-text-secondary/50 focus:border-primary focus:outline-none transition-colors"
                  />
                </div>
                <div>
                  <label className="block text-sm font-medium text-text-primary mb-1.5">Сообщение</label>
                  <textarea
                    required
                    rows={3}
                    value={partnerForm.message}
                    onChange={(e) => setPartnerForm({ ...partnerForm, message: e.target.value })}
                    placeholder="Расскажите о вашем предложении..."
                    className="w-full rounded-xl bg-background border border-border/50 px-4 py-3 text-sm text-text-primary placeholder:text-text-secondary/50 focus:border-primary focus:outline-none transition-colors resize-none"
                  />
                </div>
                <LegalConsents />
                <div className="flex flex-wrap items-center gap-4">
                  <button
                    type="submit"
                    className="inline-flex items-center gap-2 rounded-xl bg-primary px-6 py-3 font-semibold text-white hover:bg-primary-light transition-colors"
                  >
                    <Send className="w-4 h-4" />
                    Отправить заявку
                  </button>
                  <a href={`mailto:${contactInfo.email}`} className="text-sm text-primary hover:text-primary-light transition-colors">
                    {contactInfo.email}
                  </a>
                </div>
              </form>
            )}
          </div>
        </div>
      </Section>

      {/* Секция "Работа у нас" убрана — есть отдельная страница /careers */}
    </PageLayout>
  );
}
