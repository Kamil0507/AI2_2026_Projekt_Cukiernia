/**
 * Konfiguracja deweloperska (ng serve).
 *
 * Serwer Angulara stoi na 4200, API na 8000 - inne zrodlo, wiec
 * przegladarka wysyla preflight. Dozwolone adresy sa w backend/config/cors.php.
 */
export const environment = {
  production: false,
  apiUrl: 'http://localhost:8000/api/v1',
};
