export interface SocialLinks {
  vk: string;
  max: string;
  instagram: string;
}

export interface Coordinates {
  lat: number;
  lng: number;
}

export interface RouteStep {
  number: number;
  text: string;
  image?: string;
}

export interface RouteDirection {
  id: string;
  title: string;
  icon: 'metro' | 'car' | 'bus';
  steps: RouteStep[];
}

export interface ContactInfo {
  phone: string;
  address: string;
  metro: string;
  email: string;
  workingHours: string;
  social: SocialLinks;
  coordinates: Coordinates;
  howToGet: RouteDirection[];
}

export const contactInfo: ContactInfo = {
  phone: '+7 (909) 167-47-46',
  address: 'Красноярский край, г. Зеленогорск, ул. Парковая, 23',
  metro: '',
  email: 'info@termburg45.ru',
  workingHours: 'Скоро открытие',
  social: {
    vk: 'https://vk.com/club234323698',
    max: 'https://max.ru/u/f9LHodD0cOI6sfpVks80RBneR0F0vcTuG1GR1uS9Qky2HrPEneRTITCt7Lg',
    instagram: '',
  },
  coordinates: {
    lat: 56.1133,
    lng: 94.5889,
  },
  howToGet: [
    {
      id: 'car',
      title: 'На автомобиле',
      icon: 'car',
      steps: [
        { number: 1, text: 'Введите в навигаторе: Красноярский край, г. Зеленогорск, ул. Парковая, 23' },
        { number: 2, text: 'Постройте маршрут до Термбурга в удобном навигаторе' },
      ],
    },
  ],
};
