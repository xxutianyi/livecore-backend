import { type ClassValue, clsx } from 'clsx';
import dayjs from 'dayjs';
import { twMerge } from 'tailwind-merge';

export function cn(...inputs: ClassValue[]) {
  return twMerge(clsx(inputs));
}

export function formatDate(data?: string) {
  if (!data) return '-';
  return dayjs(data).tz('Asia/Shanghai').format('YYYY-MM-DD');
}

export function formatTime(data?: string) {
  if (!data) return '-';
  return dayjs(data).tz('Asia/Shanghai').format('HH:mm:ss');
}

export function formatDatetime(data?: string) {
  if (!data) return '-';
  return dayjs(data).tz('Asia/Shanghai').format('YYYY-MM-DD HH:mm:ss');
}

export function diffDatetime(from?: string, to?: string) {
  if (!from || !to) return '-';

  const seconds = dayjs(to).diff(dayjs(from), 'second');
  if (!Number.isFinite(seconds) || seconds < 0) return '-';
  if (seconds < 60) return `${seconds}秒`;

  const hours = Math.floor(seconds / 3600);
  const minutes = Math.floor((seconds % 3600) / 60);

  if (hours > 0) {
    return minutes > 0 ? `${hours}小时${minutes}分钟` : `${hours}小时`;
  }

  return `${minutes}分钟`;
}

export function csrfToken() {
  return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}
