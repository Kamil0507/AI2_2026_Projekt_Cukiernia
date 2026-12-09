import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';

import { App } from './app';
import { environment } from '../environments/environment';

describe('App', () => {
  let httpMock: HttpTestingController;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [App],
      providers: [provideHttpClient(), provideHttpClientTesting()],
    }).compileComponents();

    httpMock = TestBed.inject(HttpTestingController);
  });

  afterEach(() => {
    httpMock.verify();
  });

  it('tworzy powloke aplikacji', () => {
    const fixture = TestBed.createComponent(App);

    httpMock.expectOne(`${environment.apiUrl}/health`).flush({
      status: 'ok',
      app: 'Cukiernia',
      time: '2027-01-04T10:00:00+01:00',
      database: 'up',
    });

    expect(fixture.componentInstance).toBeTruthy();
  });

  it('pokazuje stan polaczenia z baza', () => {
    const fixture = TestBed.createComponent(App);

    httpMock.expectOne(`${environment.apiUrl}/health`).flush({
      status: 'ok',
      app: 'Cukiernia',
      time: '2027-01-04T10:00:00+01:00',
      database: 'up',
    });

    fixture.detectChanges();

    const compiled = fixture.nativeElement as HTMLElement;
    expect(compiled.textContent).toContain('polaczona');
  });
});
