const revisionKey = 'corelix_storefront_revision';
const updateEvent = 'corelix:storefront-updated';

export function publishStorefrontUpdate() {
  const revision = `${Date.now()}`;
  localStorage.setItem(revisionKey, revision);
  window.dispatchEvent(new CustomEvent(updateEvent, { detail: revision }));
}

export function onStorefrontUpdate(callback) {
  const notify = (revision) => Promise.resolve(callback(revision)).catch(() => {});
  const handleUpdate = (event) => notify(event.detail);
  const handleStorage = (event) => {
    if (event.key === revisionKey && event.newValue) notify(event.newValue);
  };

  window.addEventListener(updateEvent, handleUpdate);
  window.addEventListener('storage', handleStorage);

  return () => {
    window.removeEventListener(updateEvent, handleUpdate);
    window.removeEventListener('storage', handleStorage);
  };
}
