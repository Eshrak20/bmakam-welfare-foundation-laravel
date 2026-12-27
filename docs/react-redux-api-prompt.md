# React + Redux Toolkit API integration prompt

Copy and paste this prompt into your React frontend implementation task:

```text
Integrate the Bmakam Welfare Foundation Laravel API into this existing React + TypeScript frontend. Use the project's current Redux Toolkit, React Redux, linting, styling, and testing conventions. Inspect the existing files first and preserve the current design and form UX; do not rebuild unrelated parts of the app or change the Laravel backend.

API configuration:
- The API base URL includes `/api`, for example `http://localhost:8000/api`.
- Read it from `import.meta.env.VITE_API_BASE_URL`; use `http://localhost:8000/api` only as the development fallback.
- All API paths below are relative to that base URL.
- Send `Accept: application/json` on requests and `Content-Type: application/json` on JSON requests.
- Use `fetch` or the HTTP client already installed in the project; do not add a dependency without a clear need.

TypeScript API contracts (use these or equivalent strict types; do not use `any`):

```ts
export type ApiSuccess<T> = {
  success: true;
  message: string;
  data: T;
};

export type ApiFailure = {
  success?: false;
  message: string;
  errors?: Record<string, string[]>;
  data?: null;
};

export type DonationPayload = {
  donor_name?: string;
  email?: string;
  phone: string;
  amount: number;
  category: string;
  payment_method: "bank" | "bkash";
  transaction_id?: string;
  message?: string;
};

export type ContactMessagePayload = {
  name: string;
  email: string;
  phone?: string;
  subject: string;
  message: string;
};

export type CreatedRecord = {
  id: number;
};

export type FooterContent = {
  id: number;
  long_description_en: string | null;
  long_description_bn: string | null;
  long_description_ar: string | null;
  highlighted_description_en: string | null;
  highlighted_description_bn: string | null;
  highlighted_description_ar: string | null;
  created_at: string;
  updated_at: string;
};

export type FooterAddress = {
  id: number;
  label: string;
  street: string | null;
  address_en: string;
  address_bn: string;
  address_ar: string;
  phone: string | null;
  email: string | null;
};

export type FooterSocialMedia = {
  id: number;
  platform: string;
  icon: string | null;
  url: string;
};

export type FooterData = {
  content: FooterContent | null;
  addresses: FooterAddress[];
  social_media: FooterSocialMedia[];
};
```

Endpoints and exact formats:

1. `POST /donations`

   Required JSON fields: `phone` (string, max 30), `amount` (number, minimum 1), `category` (string, max 100), and `payment_method` (`"bank"` or `"bkash"`).
   Optional fields: `donor_name` (string, max 255), `email` (valid email, max 255), `transaction_id` (string, max 255), and `message` (string, max 2000).

   Example body:
   ```json
   {
     "donor_name": "A Donor",
     "email": "donor@example.com",
     "phone": "01700000000",
     "amount": 1000,
     "category": "Zakat",
     "payment_method": "bkash",
     "transaction_id": "TX-123",
     "message": "Optional note"
   }
   ```

   Success is HTTP `201`:
   ```json
   { "success": true, "message": "Donation submitted successfully", "data": { "id": 1 } }
   ```

2. `POST /contact-messages`

   Required JSON fields: `name` (string, max 255), `email` (valid email, max 255), `subject` (string, max 255), and `message` (string, max 10000). `phone` is optional and may be a string up to 30 characters.

   Example body:
   ```json
   {
     "name": "Visitor",
     "email": "visitor@example.com",
     "phone": "01700000000",
     "subject": "Question",
     "message": "Hello"
   }
   ```

   Success is HTTP `201`:
   ```json
   { "success": true, "message": "Contact message submitted successfully", "data": { "id": 1 } }
   ```

3. `GET /v1/footer`

   Success is HTTP `200`:
   ```json
   {
     "success": true,
     "message": "Footer data retrieved successfully.",
     "data": {
       "content": {
         "id": 1,
         "long_description_en": "…",
         "long_description_bn": null,
         "long_description_ar": null,
         "highlighted_description_en": "…",
         "highlighted_description_bn": null,
         "highlighted_description_ar": null,
         "created_at": "2026-12-27T00:00:00.000000Z",
         "updated_at": "2026-12-27T00:00:00.000000Z"
       },
       "addresses": [
         {
           "id": 1,
           "label": "Main office",
           "street": null,
           "address_en": "Address",
           "address_bn": "ঠিকানা",
           "address_ar": "العنوان",
           "phone": null,
           "email": null
         }
       ],
       "social_media": [
         { "id": 1, "platform": "Facebook", "icon": null, "url": "https://example.com" }
       ]
     }
   }
   ```
   `content` can be `null`; address and social media lists can be empty. Footer failure uses HTTP `500` and `{ "success": false, "message": "Unable to retrieve footer data.", "data": null }`.

Shared API error handling:
- Validation errors use HTTP `422` and Laravel's shape:
  `{ "message": "The given data was invalid.", "errors": { "email": ["The email field is required."] } }`
- The donation and contact endpoints are limited to 10 requests per minute and can return HTTP `429`; show a useful retry message.
- Handle non-JSON responses and network failures without pretending the request succeeded. Preserve the server `message` and field-level `errors` when present.

Implementation requirements:
1. Use Redux Toolkit `createAsyncThunk` for donation and contact submissions, and a typed Redux slice/state. Fetch footer content through the project's established Redux pattern (thunk/query layer) and avoid repeatedly requesting it on every render.
2. Add or reuse a shared typed API client. Type API responses and errors, check `response.ok`, and handle empty or invalid JSON safely. Use `rejectWithValue` with a typed error payload so components can display both the server message and `errors`.
3. Keep the existing UI, but bind inputs to the exact snake_case API payload keys when building requests. Convert `amount` to a number before submission and ensure payment method is `"bank"` or `"bkash"`.
4. Track pending, fulfilled, and rejected states for each form independently. Disable the relevant submit button while pending; display field errors beside inputs and a general message for network, rate-limit, or server failures.
5. Display the returned success message and reset a form only after its request succeeds. Do not lose field values on validation or network failure.
6. Render footer content defensively: support null content, empty arrays, and nullable fields. Use the existing language selection to choose the matching `en`, `bn`, or `ar` description/address field where applicable.
7. Keep TypeScript strict: use `RootState` and `AppDispatch` typed Redux hooks, avoid `any` and unsafe type assertions, and align with the repository's ESLint/formatting rules.
8. Add or update focused tests for successful submissions, HTTP 422 field errors, network failure, pending/disabled form state, and footer empty/null handling. Run the existing lint, type-check, and relevant tests, and fix issues introduced by this integration.
9. Do not invent endpoints or send sensitive payment data. The API does not process payments and must never receive card numbers, CVV, PINs, passwords, or other sensitive payment credentials.

Before editing, inspect the frontend's existing folder structure, store setup, form components, styling, and test tools. Then return a short summary of files changed and the commands/results for lint, type-check, and tests.
```
