import type { WPZonesDataCategory } from '@/api/wordpress';
import type { ZoneCategory } from '@/data/zoneCategories';

function filled(value: string | undefined | null): string {
  return value && value.trim() ? value.trim() : '';
}

function filledImage(value: string | number | boolean | undefined | null): string {
  if (typeof value !== 'string') return '';

  const image = value.trim();
  if (!image || image === '0' || image === 'false' || /^\d+$/.test(image)) return '';

  const isKnownImagePath = /\.(avif|gif|jpe?g|png|svg|webp)(\?.*)?$/i.test(image);
  const isResolvableLocalPath = !/^https?:\/\//i.test(image) && !image.startsWith('//');

  return isKnownImagePath || isResolvableLocalPath ? image : '';
}

function normalize(value: string | number | undefined | null): string {
  return String(value ?? '')
    .toLowerCase()
    .replace(/ё/g, 'е')
    .replace(/[^a-zа-я0-9]+/g, '');
}

function mapZoneFromWp(zone: WPZonesDataCategory, index: number): ZoneCategory {
  return {
    id: String(zone.id || index + 1),
    name: filled(zone.name),
    subtitle: filled(zone.subtitle),
    description: filled(zone.description),
    image: filledImage(zone.image),
    items: Array.isArray(zone.items)
      ? zone.items
          .map((item) => ({
            name: filled(item.name),
            temp: filled(item.temp),
            desc: filled(item.description),
            image: filledImage(item.image),
            features: Array.isArray(item.features) ? item.features.filter(Boolean) : [],
          }))
          .filter((item) => item.name)
      : [],
  };
}

function zoneMatchesId(category: ZoneCategory, id: string): boolean {
  const normalizedId = normalize(id);
  const normalizedName = normalize(category.name);

  if (category.id === id || normalize(category.id) === normalizedId) return true;

  if (normalizedId === 'steam') {
    return normalizedName.includes('парн') || normalizedName.includes('steam') || normalizedName.includes('sauna');
  }

  if (normalizedId === 'pools') {
    return normalizedName.includes('бассейн') || normalizedName.includes('pool');
  }

  if (['poolscold', 'plungepools', 'jacuzzi'].includes(normalizedId)) {
    return (
      normalizedName.includes('купел') ||
      normalizedName.includes('джакуз') ||
      normalizedName.includes('jacuzzi') ||
      normalizedName.includes('plunge')
    );
  }

  return normalizedId ? normalizedName.includes(normalizedId) : false;
}

export function mapZonesDataToCategories(zones?: WPZonesDataCategory[]): ZoneCategory[] {
  const wpZones = Array.isArray(zones) ? zones : [];

  return wpZones
    .map((zone, index) => mapZoneFromWp(zone, index))
    .filter((zone) => zone.name && zone.items.length);
}

export function findZoneCategory(categories: ZoneCategory[], id: string): ZoneCategory | undefined {
  return categories.find((category) => zoneMatchesId(category, id));
}
