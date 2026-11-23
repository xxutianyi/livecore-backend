import axios from '@/lib/axios';
import { LiveEvent } from '@/services/model';
import { useEffect } from 'react';

function leaveOnline(onlineId: string) {
  const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);
  const token = match ? decodeURIComponent(match[1]) : '';

  fetch('/api/presence/leaving', {
    method: 'POST',
    credentials: 'include',
    keepalive: true,
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
      'X-XSRF-TOKEN': token,
    },
    body: JSON.stringify({ online_id: onlineId }),
  }).catch(() => undefined);
}

export default function useOnline({ event, living }: { event?: LiveEvent; living?: boolean }) {
  useEffect(() => {
    if (!event) return;

    let onlineId: string | null = null;
    let closed = false;
    let pageHidden = false;
    const data = { living: !!living, event_id: event.id, room_id: event.room_id };

    axios.post<string>('/api/presence/joined', data).then((res) => {
      if (closed || pageHidden) {
        leaveOnline(res.data);
        return;
      }

      onlineId = res.data;
    });

    const heartbeatInterval = window.setInterval(() => {
      axios.post('/api/presence/heartbeat', data).catch(() => undefined);
    }, 10000);

    const onPageHide = () => {
      pageHidden = true;
      window.clearInterval(heartbeatInterval);
      if (onlineId) leaveOnline(onlineId);
    };

    window.addEventListener('pagehide', onPageHide);

    return () => {
      closed = true;
      window.clearInterval(heartbeatInterval);
      window.removeEventListener('pagehide', onPageHide);
      if (onlineId) leaveOnline(onlineId);
    };
  }, [event?.id, event?.room_id, living]);
}
