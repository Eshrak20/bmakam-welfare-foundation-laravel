const API_BASE_URL = import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api';

async function postForm(path, payload) {
  const response = await fetch(`${API_BASE_URL}${path}`, { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
  const body = await response.json().catch(() => ({}));
  if (!response.ok) { const error = new Error(body.message || 'Request failed'); error.validation = body.errors || {}; throw error; }
  return body;
}

export const submitDonation = (values) => postForm('/donations', values);
export const submitContactMessage = (values) => postForm('/contact-messages', values);

// React usage: set loading before calling, show error.validation on catch, show body.message on success,
// and reset the form only after the promise resolves.
