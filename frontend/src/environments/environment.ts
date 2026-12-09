/**
 * Konfiguracja produkcyjna (build do kontenera web).
 *
 * Adres wzgledny: statyczny build stoi za nginxem, ktory przekazuje /api
 * do backendu. Dzieki temu obraz nie ma zaszytej nazwy hosta i dziala
 * tak samo na localhoscie, jak na komputerze w sali.
 */
export const environment = {
  production: true,
  apiUrl: '/api/v1',
};
