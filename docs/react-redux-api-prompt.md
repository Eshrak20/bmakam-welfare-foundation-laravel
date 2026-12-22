# React + Redux API implementation prompt

Copy and paste the prompt below into your React implementation task:

```text
Build the React + Redux Toolkit integration for the Bmakam Welfare Foundation Laravel API.

Backend base URL:
- Development: http://localhost:8000/api
- Read it from VITE_API_BASE_URL, with http://localhost:8000/api as the fallback.

Public endpoints:
1. POST /donations
   JSON body: {
     donor_name?: string,
     email?: string,
     phone: string,
     amount: number,
     payment_method: string,
     transaction_id?: string,
     message?: string
   }
2. POST /contact-messages
   JSON body: {
     name: string,
     email: string,
     phone: string,
     subject: string,
     message: string
   }

Expected success response:
{ success: true, message: string, data: { id: number } }

Expected validation response:
- HTTP 422
- { message: string, errors: { [field: string]: string[] } }

Implementation requirements:
1. Use Redux Toolkit with two createAsyncThunk actions: submitDonation and
   submitContactMessage. Create a slice that tracks loading, success message,
   created record id, and field-level errors for each form.
2. Put the API base URL in a small api client module. Send Accept and
   Content-Type: application/json headers and JSON.stringify the request body.
3. Use rejectWithValue so components receive Laravel's errors object without
   losing the server message. Handle network failures with a useful fallback.
4. Disable the submit button and show a loading state while the request is
   pending. Render errors next to their matching fields. Show the server's
   success message after a 201 response and reset the form only after success.
5. Do not store passwords, card numbers, CVV, PINs, or other sensitive payment
   data. The donation API accepts only the documented payment_method and
   transaction_id values.
6. Keep components presentational where possible: dispatch the thunk from the
   form component, select status/errors with useSelector, and keep form input
   state controlled and mapped to the exact Laravel field names.
7. Include unit tests for: successful donation, 422 field validation, network
   failure, loading/disabled submit state, and successful contact submission.

Return the proposed file tree first, then the complete implementation for the
Redux store, API client, slices/thunks, and both form components. Do not invent
additional backend endpoints.
```
