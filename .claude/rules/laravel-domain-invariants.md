---
paths:
  - "app/**/*.php"
---

Invariantes de dominio de este proyecto (Sistema de Unificación de Leads) —
no negociables, aplican a cualquier archivo dentro de app/:

- NUNCA instanciar `Profile::create(...)` ni `Profile::updateOrCreate(...)`
  directo, fuera de `App\Services\ProfileMatchingService`. Toda creación o
  match de un perfil pasa por `ProfileMatchingService::createOrMatch()` —
  es la única forma de mantener la deduplicación por documento/email que
  esta app existe para garantizar.

- NUNCA asignar `$profile->profile_status_id = ...` ni hacer
  `$profile->update(['profile_status_id' => ...])` directo, fuera de
  `App\Services\ProfileStatusService`. Todo cambio de estado pasa por
  `ProfileStatusService::change()`, que además deja una fila en
  `profile_status_history` para auditoría — un cambio directo rompe esa
  trazabilidad.

- Si necesitas alguna de estas operaciones desde un Controller, Job, o
  componente Livewire: inyecta o resuelve el Service correspondiente. No
  repliques la lógica de matching o de cambio de estado en otro lugar.
