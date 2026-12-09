import { Injectable, effect, signal } from '@angular/core';

export type Theme = 'light' | 'dark';

const STORAGE_KEY = 'cukiernia.theme';

/**
 * Motyw jasny i ciemny.
 *
 * Wybor uzytkownika wygrywa z ustawieniem systemu, ale tylko jesli go dokonal.
 * Dopoki nie kliknal przelacznika, aplikacja idzie za prefers-color-scheme -
 * inaczej ktos z ciemnym systemem dostaje bialy ekran w nocy.
 *
 * Motyw siedzi w atrybucie data-theme na <html>, a kolory sa zmiennymi CSS
 * w styles.scss. Zadnych klas motywu w komponentach.
 */
@Injectable({ providedIn: 'root' })
export class ThemeService {
  private readonly current = signal<Theme>(this.initial());

  readonly theme = this.current.asReadonly();

  constructor() {
    effect(() => {
      const theme = this.current();
      document.documentElement.setAttribute('data-theme', theme);
      localStorage.setItem(STORAGE_KEY, theme);
    });
  }

  toggle(): void {
    this.current.update((theme) => (theme === 'dark' ? 'light' : 'dark'));
  }

  set(theme: Theme): void {
    this.current.set(theme);
  }

  private initial(): Theme {
    const saved = localStorage.getItem(STORAGE_KEY);

    if (saved === 'light' || saved === 'dark') {
      return saved;
    }

    return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
  }
}
