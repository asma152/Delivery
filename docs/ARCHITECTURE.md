# Architecture Wassili Route

Objectif: garder une plateforme logistique reelle, maintenable, securisee et prete SaaS.

## Structure PHP

```text
app/
 ├── Actions/
 │   ├── Orders/
 │   ├── Returns/
 │   ├── Runsheets/
 │   └── Integrations/
 │
 ├── Http/
 │   ├── Controllers/
 │   │   └── Admin/
 │   │       ├── Dashboard/
 │   │       ├── Orders/
 │   │       ├── Returns/
 │   │       ├── Runsheets/
 │   │       ├── Stock/
 │   │       ├── Drivers/
 │   │       └── Integrations/
 │   ├── Requests/
 │   │   ├── Orders/
 │   │   ├── Returns/
 │   │   ├── Runsheets/
 │   │   ├── Stock/
 │   │   ├── Drivers/
 │   │   └── Integrations/
 │   └── Middleware/
 │
 ├── Models/
 ├── Policies/
 ├── Services/
 │   ├── Dashboard/
 │   ├── Orders/
 │   ├── Returns/
 │   ├── Runsheets/
 │   ├── Stock/
 │   ├── Drivers/
 │   └── Integrations/
 │
 └── View/
     └── Components/
```

## Structure Blade

Les vues Blade restent dans `resources/views`, jamais dans `app/View`.

```text
resources/views/admin/
 ├── dashboard/
 ├── orders/
 ├── returns/
 ├── runsheets/
 ├── stock/
 ├── drivers/
 └── integrations/
```

`app/View/Components` est reserve uniquement aux composants PHP Laravel.

## Regle de separation

- Controller: recoit la requete, appelle une action ou un service, retourne une reponse.
- Request: valide les donnees HTTP.
- Action: represente une intention metier courte comme scanner une commande ou ouvrir une operation.
- Service: contient la logique metier reutilisable.
- Model: relations base de donnees, casts, scopes.
- Blade: affichage uniquement.
- Migration: structure de base de donnees.
- Policy: autorisation et securite.

## Modules alignes

- Dashboard: `App\Services\Dashboard\DashboardService`
- Commandes: `App\Services\Orders\OrderWorkflowService`
- Retours: `App\Services\Returns\ReturnWorkflowService`
- Runsheets: `App\Services\Runsheets\RunsheetWorkflowService`
- Stock: `App\Services\Stock\StockWorkflowService`
- Livreurs et expediteurs: `App\Services\Drivers\DriverService`, `App\Services\Drivers\ShipperService`
- Integrations: `App\Services\Integrations\IntegrationCatalogService`, `App\Services\Integrations\IntegrationOperationService`

## Securite

- Toutes les routes admin passent par `auth`.
- Les restrictions fines doivent passer par `Policies`.
- Les vues ne doivent pas contenir de fake data.
- Les exports, impressions et operations doivent toujours partir des donnees MySQL reelles.
