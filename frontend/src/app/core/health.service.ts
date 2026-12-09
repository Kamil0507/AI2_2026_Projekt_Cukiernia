import { HttpClient } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';

import { environment } from '../../environments/environment';

export interface Health {
  status: string;
  app: string;
  time: string;
  database: 'up' | 'down';
}

/**
 * Sprawdzenie, czy API odpowiada i czy widzi baze.
 *
 * Wzorzec dla pozostalych serwisow: adres budowany z environment.apiUrl,
 * typowana odpowiedz, zero logiki w komponencie.
 */
@Injectable({ providedIn: 'root' })
export class HealthService {
  private readonly http = inject(HttpClient);

  check(): Observable<Health> {
    return this.http.get<Health>(`${environment.apiUrl}/health`);
  }
}
