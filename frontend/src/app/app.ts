import { Component, inject, signal } from '@angular/core';
import { RouterOutlet } from '@angular/router';

import { Health, HealthService } from './core/health.service';
import { ThemeService } from './core/theme.service';

/**
 * Powloka aplikacji.
 *
 * Na razie pokazuje tylko, czy caly stos stoi: SPA -> API -> PostgreSQL.
 * Docelowo zostanie tu naglowek z nawigacja, przelacznik motywu i <router-outlet>.
 */
@Component({
  selector: 'app-root',
  imports: [RouterOutlet],
  templateUrl: './app.html',
  styleUrl: './app.scss',
})
export class App {
  private readonly healthService = inject(HealthService);

  protected readonly theme = inject(ThemeService);

  protected readonly health = signal<Health | null>(null);
  protected readonly loading = signal(true);
  protected readonly error = signal<string | null>(null);

  constructor() {
    this.healthService.check().subscribe({
      next: (health) => {
        this.health.set(health);
        this.loading.set(false);
      },
      error: () => {
        this.error.set('Brak odpowiedzi z API. Sprawdz, czy kontenery dzialaja.');
        this.loading.set(false);
      },
    });
  }
}
