window.HeritageAdminTime = {
  format(value) {
    if (!value || String(value).startsWith('0000')) return 'Chưa ghi nhận';
    const text = String(value).trim();
    const date = new Date(/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/.test(text) ? text.replace(' ','T')+'+07:00' : text);
    if (!Number.isFinite(date.getTime())) return 'Chưa ghi nhận';
    const parts = Object.fromEntries(new Intl.DateTimeFormat('en-GB',{timeZone:'Asia/Ho_Chi_Minh',day:'2-digit',month:'2-digit',year:'numeric',hour:'2-digit',minute:'2-digit',hourCycle:'h23'}).formatToParts(date).map(p=>[p.type,p.value]));
    return `${parts.day}/${parts.month}/${parts.year} ${parts.hour}:${parts.minute}`;
  }
};
