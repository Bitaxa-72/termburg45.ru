import { useState, useMemo } from 'react';
import { Filter, PlayCircle } from 'lucide-react';
import PageLayout from '@/components/layout/PageLayout';
import PageHero from '@/components/shared/PageHero';
import Section from '@/components/ui/Section';
import ImageLightbox from '@/components/shared/ImageLightbox';
import { useGallery, usePageContent } from '@/hooks/useWordPressData';
import WPContentBlocks from '@/components/shared/WPContentBlocks'; /* WP_PAGE_CONTENT_HOOK */
import { mapGalleryData } from '@/utils/galleryData';

const categories = [
  { id: 'all', name: 'Все' },
  { id: 'pool', name: 'Бассейн' },
  { id: 'sauna', name: 'Парные' },
  { id: 'interior', name: 'Интерьер' },
  { id: 'spa', name: 'SPA' },
  { id: 'events', name: 'Мероприятия' },
];

export default function GalleryPage() {
  // WP-редактируемый контент из ACF (см. WP-админ → Контент страниц).
  // Если в админке для slug «gallery» добавлены блоки — они показываются после PageHero.
  const { data: pageContent } = usePageContent('gallery');

  const [activeCategory, setActiveCategory] = useState('all');
  const [lightboxOpen, setLightboxOpen] = useState(false);
  const [currentIndex, setCurrentIndex] = useState(0);
  const { data: wpGallery } = useGallery();

  const actualGallery = useMemo(() => mapGalleryData(wpGallery), [wpGallery]);

  const filteredItems = useMemo(() => {
    if (activeCategory === 'all') return actualGallery;
    return actualGallery.filter((item) => item.category === activeCategory);
  }, [activeCategory, actualGallery]);

  const visibleCategories = useMemo(() => (
    categories.filter((cat) => cat.id === 'all' || actualGallery.some((item) => item.category === cat.id))
  ), [actualGallery]);

  const openLightbox = (index: number) => {
    setCurrentIndex(index);
    setLightboxOpen(true);
  };

  const lightboxImages = filteredItems.map((item) => ({
    src: item.src,
    alt: item.alt,
    mediaType: item.mediaType,
    poster: item.poster,
  }));

  return (
    <PageLayout
      title="Фотогалерея"
      description="Фотографии термального комплекса Термбург — бассейны, парные, SPA и атмосфера."
    >
      <PageHero
        title="Фотогалерея"
        subtitle="Загляните внутрь Термбурга"
        backgroundImage="/images/heroes/gallery.webp"
      />
      {pageContent?.blocks?.length > 0 && <WPContentBlocks blocks={pageContent.blocks} />}

      <Section>
        {/* Filters */}
        <div className="flex flex-wrap items-center gap-2 mb-8">
          <Filter className="h-4 w-4 text-text-secondary" />
          {visibleCategories.map((cat) => (
            <button
              key={cat.id}
              type="button"
              onClick={() => setActiveCategory(cat.id)}
              className={`rounded-lg px-4 py-2 text-sm font-medium transition-all duration-200 ${
                activeCategory === cat.id
                  ? 'bg-primary text-white'
                  : 'bg-surface-warm text-text-secondary hover:text-text-primary'
              }`}
            >
              {cat.name}
            </button>
          ))}
        </div>

        {/* Gallery Grid */}
        {filteredItems.length > 0 ? (
        <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 md:gap-4">
          {filteredItems.map((item, index) => (
            <button
              key={item.id}
              type="button"
              onClick={() => openLightbox(index)}
              className="group relative overflow-hidden rounded-xl aspect-square cursor-pointer"
            >
              {item.poster || item.mediaType === 'image' ? (
                <img
                  src={item.poster || item.src}
                  alt={item.alt}
                  className="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110"
                  loading="lazy"
                />
              ) : (
                <div className="flex h-full w-full items-center justify-center bg-surface-warm text-primary">
                  <PlayCircle className="h-10 w-10" />
                </div>
              )}
              {item.mediaType === 'video' && (
                <div className="absolute inset-0 flex items-center justify-center">
                  <span className="rounded-full bg-black/55 p-3 text-white backdrop-blur-sm transition-transform duration-300 group-hover:scale-110">
                    <PlayCircle className="h-7 w-7" />
                  </span>
                </div>
              )}
              <div className="absolute inset-0 bg-gradient-to-t from-black/70 via-black/0 to-black/0 opacity-0 group-hover:opacity-100 transition-opacity duration-300" />

              <div className="absolute bottom-0 left-0 right-0 p-3 translate-y-full group-hover:translate-y-0 transition-transform duration-300">
                <p className="text-white text-sm font-medium">{item.alt}</p>
              </div>
            </button>
          ))}
        </div>
        ) : (
          <div className="rounded-2xl border border-border/50 bg-surface p-8 text-center text-text-secondary">
            Фотографии появятся позже.
          </div>
        )}

        {/* Counter */}
        <div className="mt-8 text-center text-text-secondary text-sm">
          Показано {filteredItems.length} из {actualGallery.length} фотографий
        </div>
      </Section>

      {/* Lightbox */}
      {lightboxOpen && (
        <ImageLightbox
          images={lightboxImages}
          currentIndex={currentIndex}
          onClose={() => setLightboxOpen(false)}
          onNavigate={setCurrentIndex}
        />
      )}
    </PageLayout>
  );
}
