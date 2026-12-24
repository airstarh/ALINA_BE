# ALINA code contracts

Do always follow code traditions.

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

## ../ALINA_FE - main UI core.

Current User:
Ajax Calls: 


## ../ALINA_V/010.d - mostly re-uses code from ALINA_FE

