# P10 editorial and private consultation

Authorized by owner-provided Phase 10 v1.0. Native WordPress editorial content and a private, administrator-managed guest consultation workflow. No P10 merge or P11 without review. P09 release blockers and prior visual, WC-inactive, Antigravity and cold-start limitations remain open.

The authoritative detailed requirements and acceptance gates A01–A08 are the owner-supplied Phase 10 v1.0 instruction. Existing owner data and persistent demos must be preserved. Do not send automatic SMS or email or expose consultation data publicly.

## P10-D local acceptance matrix

| Scope | Local evidence | Remaining boundary |
| --- | --- | --- |
| Consultation capabilities, receipt, consent, locks and privacy | WordPress role checks, five-role HTTP/XML-RPC rejection, receipt storage failure, replay, concurrent update/deletion, POST search and consent in isolated tests | Owner-approved retention and secure verified disclosure/deletion procedure required before release |
| Editorial navigation and products | Combined taxonomy/search/reset browser test; native editor selection/save/reload/removal and inaccessible-product exclusion | Independent visual review |
| About, captions and review | Native settings save/reload and restoration, administrator WebVTT picker, format/origin/size checks, fresh approval, synthetic MP4 and captions played in Edge | Real educational video remains hidden until reviewed captions and alternative are available; large-video fingerprint read cost needs production review |
| Functional and visual regressions | Guest/admin HTTP, role/security cases, storefront and checkout GETs, OTP guard regression; masked 390/1280 review ZIP outside Git | Independent visual/accessibility review remains open |
| Delivery | Draft PR #11 tracks the final pushed SHA and CI | No merge, release or P11 without independent approval |

Production release also requires real MeliPayamak delivery verification, operational identity-key provisioning and recovery, real payment/shipping/callback and existing-order retry compatibility, verified content authenticity and all earlier release gates.
