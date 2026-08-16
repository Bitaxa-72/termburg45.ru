import { Camera, Image, Magnet, Printer } from 'lucide-react';
import PageLayout from '@/components/layout/PageLayout';
import PageHero from '@/components/shared/PageHero';
import Container from '@/components/ui/Container';
import Section from '@/components/ui/Section';
import WPContentBlocks from '@/components/shared/WPContentBlocks';
import { usePageContent, usePhotoServices } from '@/hooks/useWordPressData';
import type { WPPhotoServiceCategory } from '@/api/wordpress';
import { photoServiceCategories, type PhotoServiceCategory } from '@/data/photoServices';

const photoServicesPriceImageFallback = '/images/photo-services-price.jpg';

const categoryIcons: Record<string, React.ReactNode> = {
  'photo-session': <Camera className="h-5 w-5" />,
  prints: <Printer className="h-5 w-5" />,
  magnets: <Magnet className="h-5 w-5" />,
};

const categoryIds: Record<string, string> = {
  'Фотосессия': 'photo-session',
  'Фотография': 'prints',
  'Магниты': 'magnets',
};

function normalizePhotoServiceCategories(
  categories?: WPPhotoServiceCategory[] | Record<string, WPPhotoServiceCategory>
): PhotoServiceCategory[] {
  const raw = Array.isArray(categories) ? categories : categories ? Object.values(categories) : [];

  return raw
    .map((category, categoryIndex) => {
      const title = category.name?.trim();
      const id = (title && categoryIds[title]) || category.id || `photo-category-${categoryIndex}`;
      const items = Array.isArray(category.items)
        ? category.items
            .map((item, itemIndex) => ({
              id: `${id}-${itemIndex}`,
              name: item.name?.trim() || '',
              note: item.note?.trim() || undefined,
              price: Number(item.price) || 0,
            }))
            .filter((item) => item.name)
        : [];

      return {
        id,
        title: title || `Категория ${categoryIndex + 1}`,
        items,
      };
    })
    .filter((category) => category.items.length > 0);
}

function PriceRow({ item }: { item: PhotoServiceCategory['items'][number] }) {
  return (
    <div className="grid grid-cols-[minmax(0,1fr)_auto] items-end gap-3 rounded-xl border border-border/50 bg-surface px-4 py-3 sm:px-5">
      <div className="min-w-0">
        <div className="text-sm font-semibold text-text-primary sm:text-base">{item.name}</div>
        {item.note && (
          <div className="mt-0.5 text-xs text-text-secondary sm:text-sm">{item.note}</div>
        )}
      </div>
      <div className="whitespace-nowrap text-sm font-bold text-primary sm:text-base">
        {item.price.toLocaleString('ru-RU')}&nbsp;&#8381;
      </div>
    </div>
  );
}

function PriceCategory({ category }: { category: PhotoServiceCategory }) {
  return (
    <div>
      <div className="mb-4 flex items-center gap-2 text-primary">
        {categoryIcons[category.id] || <Image className="h-5 w-5" />}
        <h3 className="font-heading text-xl font-bold text-text-primary">{category.title}</h3>
      </div>
      <div className="space-y-2">
        {category.items.map((item) => (
          <PriceRow key={item.id} item={item} />
        ))}
      </div>
    </div>
  );
}

function PhotoPricePoster({ image }: { image: string }) {
  return (
    <section className="photo-services-poster bg-surface py-8">
      <Container>
        <div className="photo-services-poster__frame mx-auto max-w-3xl px-3 sm:px-0">
          <img
            className="photo-services-poster__image block h-auto w-full rounded-[18px] object-contain shadow-[0_24px_80px_rgba(15,23,42,0.22)] ring-1 ring-black/5"
            src={image}
            alt="Прайс фотоуслуг"
            loading="lazy"
          />
        </div>
      </Container>
    </section>
  );
}

function PhotoServicesList({
  title,
  subtitle,
  categories,
}: {
  title: string;
  subtitle: string;
  categories: PhotoServiceCategory[];
}) {
  return (
    <Section title={title} subtitle={subtitle}>
      <div className="mx-auto grid max-w-4xl gap-8 md:grid-cols-2">
        {categories.map((category) => (
          <PriceCategory key={category.id} category={category} />
        ))}
      </div>
    </Section>
  );
}

export default function PhotoServicesPage() {
  const { data: pageContent } = usePageContent('photo-services');
  const { data: photoServices } = usePhotoServices();
  const wpCategories = normalizePhotoServiceCategories(photoServices?.categories);
  const categories = wpCategories.length > 0 ? wpCategories : photoServiceCategories;
  const priceImage =
    typeof photoServices?.priceImage === 'string' && photoServices.priceImage.trim()
      ? photoServices.priceImage
      : photoServicesPriceImageFallback;
  const categoriesTitle = photoServices?.categoriesTitle || 'Фотоуслуги';
  const categoriesSubtitle =
    photoServices?.categoriesSubtitle || 'Печать фотографий, магниты и фотосессии в комплексе';

  return (
    <PageLayout title="Фотоуслуги" description="Фотоуслуги в термальном комплексе Термбург: фотосессии, печать фотографий и магниты.">
      <PageHero
        title="Фотоуслуги"
        subtitle="Фотосессии и печать снимков"
        backgroundImage="/images/heroes/services.webp"
      />
      {pageContent?.blocks?.length > 0 && <WPContentBlocks blocks={pageContent.blocks} />}
      <PhotoPricePoster image={priceImage} />
      <PhotoServicesList
        title={categoriesTitle}
        subtitle={categoriesSubtitle}
        categories={categories}
      />
    </PageLayout>
  );
}
