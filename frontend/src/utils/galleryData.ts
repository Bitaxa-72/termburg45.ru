import type { WPAboutGalleryPhoto, WPGalleryItem } from '@/api/wordpress';

export type GalleryCategory = 'pool' | 'sauna' | 'interior' | 'spa' | 'events';
export type GalleryMediaType = 'image' | 'video';

export interface GalleryDisplayItem {
  id: number;
  src: string;
  poster: string;
  alt: string;
  category: GalleryCategory;
  mediaType: GalleryMediaType;
}

function normalizeCategory(category?: string): GalleryCategory {
  const value = (category || '').trim().toLowerCase();

  if (['pool', 'pools', 'bassейн', 'бассейн', 'бассейны'].includes(value)) {
    return 'pool';
  }

  if (['sauna', 'steam', 'steam_rooms', 'steam-rooms', 'парная', 'парные'].includes(value)) {
    return 'sauna';
  }

  if (['spa', 'спа'].includes(value)) {
    return 'spa';
  }

  if (['event', 'events', 'мероприятие', 'мероприятия', 'события'].includes(value)) {
    return 'events';
  }

  return 'interior';
}

function filled(value: string | undefined | null): string {
  return value && value.trim() ? value.trim() : '';
}

export function mapGalleryData(
  items?: Array<WPGalleryItem | WPAboutGalleryPhoto> | null,
  fallback: GalleryDisplayItem[] = [],
): GalleryDisplayItem[] {
  const wpItems = Array.isArray(items) ? items : [];
  const mapped = wpItems
    .map((item, index): GalleryDisplayItem | null => {
      const video = filled(item.video);
      const image = filled(item.image) || filled(item.url);
      const rawSrc = filled(item.src);
      const mediaType: GalleryMediaType = item.mediaType === 'video' || video ? 'video' : 'image';
      const src = mediaType === 'video' ? video || rawSrc : image || rawSrc;
      const poster = mediaType === 'video'
        ? filled(item.videoPoster) || filled(item.video_poster) || filled(item.poster) || image
        : filled(item.poster) || image || rawSrc;
      const title = 'title' in item ? item.title : undefined;
      const category = 'category' in item ? item.category : undefined;

      if (!src) {
        return null;
      }

      return {
        id: Number(item.id) || index + 1,
        src,
        poster,
        alt: filled(item.caption) || filled(item.alt) || filled(title) || `Фото ${index + 1}`,
        category: normalizeCategory(category),
        mediaType,
      };
    })
    .filter((item): item is GalleryDisplayItem => Boolean(item));

  return mapped.length ? mapped : fallback;
}
