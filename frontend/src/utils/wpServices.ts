import type { WPService, WPServicesResponse } from '@/api/wordpress';
import type { ServiceItem } from '@/data/services';

export function wpToServiceItem(wp: WPService): ServiceItem {
  return {
    id: wp.slug || String(wp.id),
    name: wp.name,
    duration: wp.duration || '',
    price: wp.price || 0,
    priceNote: wp.priceNote || undefined,
    description: wp.description || '',
    fullDescription: wp.fullDescription || undefined,
    includes: wp.includes?.length ? wp.includes : undefined,
  };
}

export function wpServiceItems(
  services: WPServicesResponse | null | undefined,
  category: string,
  fallback: ServiceItem[],
): ServiceItem[] {
  const items = services?.[category]?.items;
  return items?.length ? items.map(wpToServiceItem) : fallback;
}

export function wpServiceImages(services: WPServicesResponse | null | undefined): Record<string, string> {
  const images: Record<string, string> = {};

  Object.values(services || {}).forEach((category) => {
    category?.items?.forEach((service) => {
      if (service.image) {
        images[service.slug || String(service.id)] = service.image;
      }
    });
  });

  return images;
}
