import { describe, expect, it } from 'vitest';
import { addBusinessDays, dateInputValue, getNonresidentMinDate } from './NonresidentGate';

describe('nonresident minimum entry date', () => {
  it('counts ten weekdays from a Friday', () => {
    const start = new Date(2026, 6, 3);

    expect(dateInputValue(addBusinessDays(start, 10))).toBe('2026-07-17');
    expect(getNonresidentMinDate(10, start)).toBe('2026-07-18');
  });

  it('does not count a weekend start', () => {
    const start = new Date(2026, 6, 4);

    expect(getNonresidentMinDate(10, start)).toBe('2026-07-18');
  });

  it('skips both weekends across a ten-day period', () => {
    const start = new Date(2026, 6, 6);

    expect(getNonresidentMinDate(10, start)).toBe('2026-07-21');
  });
});
