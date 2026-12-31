# ALINA code contracts

Do always follow code traditions.

## Code style
 
 - ALINA_BE: .php-cs-fixer.alina.php
 - ALINA_FE: eslint.config.mjs
 - ALINA_v/010.d: (ToDo) eslint.config.mjs

## ALINA_BE PHP

Applivation entry point:
    server/srv/alina/App.php
ORM: 
    server/srv/alina/mvc/Model/_BaseAlinaModel.php
MVC folder:
    server/srv/alina/mvc
Current User:
    server/srv/alina/mvc/Model/CurrentUser.php
Security:
    server/srv/alina/Watcher.php
Applications which use ALINA:
    server/srv/alina_consumers
Web Public Dir:
    server/var/www
Web Sources for each Public DIr in "server/var/www:
    server/srv/alina_consumers/zero.home/.WwwDiff
Special attention to admin script (build public web source):
    admin/do/code/compile.wwwdiff.sh

## Vue 3

### Naming, Flow.

In order5 to simplify code search/re-naming/re-factoring we agree:

1. Despite on HTML recommendations all vue-related properties when they are passed to a component as attributes MUST be named exactly as they are nemed in javascript code!  
Never: prop-to-component
Always: propToComponent

2. Despite on HTML recommendations all vue-related components in templates MUST be named exactly as they are nemed in javascript code!  
Never: <component-name />
Always: <ComponentName />

3. If array or object is passed to a component as property - mutation of property is allowd according to javascript fundamentals: they are passed by reference.

4. HTML classes are allowed to name as MyClass or myClass when they come from JS code.

### CSS

We hate @media definitions. We prefer  CSS functions.

Shared form CSS uses the `a-shared-*` namespace. These classes are the common
contract for Vue-rendered and PHP-rendered forms.

Interactive controls and field structure:

- `a-shared-form-interactive` — input, native select, textarea, or custom
  interactive control surface.
- `a-shared-form-unit` — the real `<label>` wrapper for one field.
- `a-shared-form-caption` — the visible field caption.

Action groups:

- `a-shared-form-actions` — horizontal, wrapping action group with the common
  gap.
- `a-shared-form-actions-end` — right-aligns the group.
- `a-shared-form-actions-stack` — places caption/status content above actions.
- `a-shared-form-actions-stable` — reserves stable action slots when controls
  change with view/edit state.

Buttons:

- `a-shared-btn` — the common button appearance.
- `a-shared-btn-primary` — primary action variant.
- `a-shared-btn-danger` — destructive action variant.
- `a-shared-btn-icon` — compact icon/action variant.

The final shared form system must not depend on Bootstrap `btn`, `btn-*`, or
Bootstrap form-control classes. Compatibility classes may exist temporarily
during migration, but new code must use `a-shared-*` classes.

Real labels must wrap the interactive control whenever that is useful for
native label activation:

```html
<label class="a-shared-form-unit">
  <span class="a-shared-form-caption">Email</span>
  <input class="a-shared-form-interactive" type="email">
</label>
```

Checkbox, radio, and file controls must keep the actual input inside the
label. Vue and PHP do not need identical DOM for custom selects: Vue may keep
its searchable/tree/chip implementation, while PHP may use a native `<select>`.
They must share the same outer classes, visual states, and accessibility
meaning.

Shared form CSS must use modern intrinsic layout techniques (flex, grid,
`minmax`, `min()`, `max()`, `clamp()`, wrapping, and intrinsic sizing). Do not
add media queries to the shared form stylesheet.


## ../ALINA_FE - main UI core.

Current User:
Ajax Calls: 


## ../ALINA_V/010.d - mostly re-uses code from ALINA_FE

