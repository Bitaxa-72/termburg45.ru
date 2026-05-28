import { useState, useMemo } from 'react';
import { Link } from 'react-router-dom';
import { ArrowRight, PlayCircle } from 'lucide-react';
import Section from '@/components/ui/Section';
import ImageLightbox from '@/components/shared/ImageLightbox';
import { useImages } from '@/hooks/useImage';
import { useGallery } from '@/hooks/useWordPressData';
import { mapGalleryData } from '@/utils/galleryData';

function isResolvedImageUrl(src: string): boolean {
  return /^(https?:)?\/\//.test(src) || src.startsWith('/');
}

export default function GallerySection() {
  const [lightboxOpen, setLightboxOpen] = useState(false);
  const [currentIndex, setCurrentIndex] = useState(0);
  const { data: wpGallery } = useGallery();

  const sourceItems = useMemo(
    () => mapGalleryData(wpGallery).slice(0, 8),
    [wpGallery],
  );

  // Get all image paths for useImages hook
  const imagePaths = useMemo(
    () => sourceItems
      .map((item) => (item.mediaType === 'video' ? item.poster : item.src))
      .filter((src) => src && !isResolvedImageUrl(src)),
    [sourceItems],
  );
  const imageUrls = useImages(imagePaths);

  // Map gallery items with resolved URLs
  const galleryItems = useMemo(() => sourceItems.map((item) => {
    const previewSrc = item.mediaType === 'video' ? item.poster : item.src;
    const resolvedPreviewSrc = previewSrc && isResolvedImageUrl(previewSrc)
      ? previewSrc
      : previewSrc
        ? imageUrls[previewSrc] || `/images/${previewSrc}`
        : '';

    return {
      ...item,
      resolvedPreviewSrc,
      resolvedMediaSrc: item.mediaType === 'video' ? item.src : resolvedPreviewSrc,
    };
  }), [imageUrls, sourceItems]);

  const openLightbox = (index: number) => {
    setCurrentIndex(index);
    setLightboxOpen(true);
  };

  const lightboxImages = galleryItems.map((item) => ({
    src: item.resolvedMediaSrc,
    alt: item.alt,
    mediaType: item.mediaType,
    poster: item.resolvedPreviewSrc,
  }));

  return (
    <Section
      title="Фотогалерея"
      subtitle="Загляните внутрь Термбурга"
    >
      {/* Gallery Grid */}
      {galleryItems.length > 0 ? (
      <div className="grid grid-cols-2 md:grid-cols-4 gap-3 md:gap-4">
        {galleryItems.map((item, index) => (
          <button
            key={item.id}
            type="button"
            onClick={() => openLightbox(index)}
            className={`group relative overflow-hidden rounded-xl aspect-square cursor-pointer ${
              index === 0 ? 'md:col-span-2 md:row-span-2' : ''
            }`}
          >
            {item.resolvedPreviewSrc ? (
              <img
                src={item.resolvedPreviewSrc}
                alt={item.alt}
                className="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110"
                loading="lazy"
              />
            ) : (
              <div className="h-full w-full bg-text-primary" />
            )}
            {item.mediaType === 'video' && (
              <div className="absolute inset-0 flex items-center justify-center bg-black/15">
                <PlayCircle className="h-12 w-12 text-white drop-shadow-lg" />
              </div>
            )}
            <div className="absolute inset-0 bg-gradient-to-t from-black/60 via-black/0 to-black/0 opacity-0 group-hover:opacity-100 transition-opacity duration-300" />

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

      {/* CTA */}
      <div className="mt-8 text-center">
        <Link
          to="/gallery"
          className="inline-flex items-center gap-2 px-6 py-3 bg-primary/10 hover:bg-primary/20 text-primary font-medium rounded-xl transition-colors"
        >
          Смотреть все фото
          <ArrowRight className="w-4 h-4" />
        </Link>
      </div>

      {/* Lightbox */}
      {lightboxOpen && (
        <ImageLightbox
          images={lightboxImages}
          currentIndex={currentIndex}
          onClose={() => setLightboxOpen(false)}
          onNavigate={setCurrentIndex}
        />
      )}
    </Section>
  );
}
