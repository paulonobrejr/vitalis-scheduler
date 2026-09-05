# ADR 0004 — Authentication and data minimization (LGPD)

## Status
Accepted — **updated by [ADR 0006](0006-cpf-encryption-at-rest.md)**, which resolves the "encrypt CPF at rest" trade-off listed below under "Alternatives considered": the CPF is now stored encrypted (`encrypted` cast), with a blind index (`cpf_hash`) to sustain uniqueness and lookup. The rest of this ADR (Sanctum with Bearer tokens, roles, API minimization) remains valid.

## Context

Patient data involves health information and personal data (CPF, phone, email, date of
birth), classified as sensitive personal data under Brazil's LGPD (data protection law,
similar to GDPR) (art. 5, II). It had to be decided whether real authentication was
worth implementing and how to differentiate what each type of user can see.

## Decision

**Authentication via Laravel Sanctum, with API (Bearer) tokens, not cookie-based
sessions.** Bearer tokens avoid same-site cookie restrictions when the frontend and API
end up hosted on different domains (e.g. Vercel + Railway).

**Two roles (`UserRole`): `reception` and `practitioner`.**
- `reception` manages the registry and can see/move any appointment.
- `practitioner` can only see and move their **own** appointments
  (`AppointmentPolicy` filters by `practitioner_id`), and receives the patient's CPF
  **masked** (`***.***.***-XX`) instead of the full value.

Minimization happens in `PatientResource::toArray()`, which decides based on
`$request->user()->isReception()` whether to return the full or masked CPF — applied
uniformly across any endpoint that serializes a patient.

Write authorization uses Policies (`AppointmentPolicy`, `PatientPolicy`): registering
patients and practitioners is exclusive to `reception`; moving an appointment requires
being `reception` or the practitioner who owns it.

## Consequences

**Positive**
- The LGPD rule is verifiable by an automated test
  (`tests/Feature/PatientDataExposureTest.php`), not just described in prose.
- Minimization is centralized in the Resource: new endpoints that return patient data
  automatically inherit the protection.

**Trade-offs**
- Sanctum tokens require a database query on every authenticated request — an
  acceptable cost at this system's volume, mitigable with token lookup caching if
  needed.
- There's no bulk token revocation per device ("sign out of all devices") — each token
  is revoked individually via logout.
- `PatientPolicy::view` allows any authenticated user to see a patient's record; the
  real restriction of "a practitioner only sees patients they have an appointment with"
  happens in the appointment listing, not in a direct `Patient` read policy. An endpoint
  that listed patients independently would need an additional rule — documented as a
  known limitation.
- ~~The CPF is stored in plain text in the database (not `encrypted`), because
  Laravel's encrypter uses a random IV per call, which would break `unique` and CPF
  lookups without an auxiliary deterministic hash.~~ Resolved by
  [ADR 0006](0006-cpf-encryption-at-rest.md), which introduces `cpf_hash` as a blind
  index to sustain uniqueness and lookup.
