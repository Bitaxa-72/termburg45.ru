export interface PhotoServiceItem {
  id: string;
  name: string;
  price: number;
  note?: string;
}

export interface PhotoServiceCategory {
  id: string;
  title: string;
  items: PhotoServiceItem[];
}

export const photoServiceCategories: PhotoServiceCategory[] = [
  {
    id: 'photo-session',
    title: 'Фотосессия',
    items: [
      { id: 'session-10', name: '10 кадров', note: '2 печатные', price: 2250 },
      { id: 'session-15', name: '15 кадров', note: '5 печатных', price: 2925 },
      { id: 'session-25', name: '25 кадров', note: '7 печатных', price: 4500 },
      { id: 'session-35', name: '35 кадров', note: '10 печатных', price: 6000 },
      { id: 'session-50', name: '50 кадров', note: '10 печатных', price: 7500 },
      { id: 'session-70', name: '70 кадров', note: '15 печатных', price: 9750 },
    ],
  },
  {
    id: 'prints',
    title: 'Фотография',
    items: [
      { id: 'print-a4', name: 'A4', price: 675 },
      { id: 'print-a5', name: 'A5', price: 450 },
      { id: 'print-a6', name: 'A6', price: 375 },
    ],
  },
  {
    id: 'magnets',
    title: 'Магниты',
    items: [
      { id: 'magnet-10x15', name: '10x15', price: 1000 },
      { id: 'magnet-10x7', name: '10x7', price: 700 },
    ],
  },
];
