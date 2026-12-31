# Demo pubblica

Server con Docker e un Traefik già attivo (qui: Oracle, Traefik di Pangolin), dietro il proxy Cloudflare.

## 1. DNS (Cloudflare)
Due record A verso l'IP del server, **con proxy attivo**: `recapp` e `recapp-files`.

## 2. Avvio
```bash
git clone https://github.com/Aleshhhh/RecApp.git && cd RecApp
docker network ls            # il Traefik deve stare sulla rete indicata da EDGE_NETWORK (default: pangolin)
./scripts/demo-deploy.sh     # crea .env.demo con password casuali, builda e avvia
```

## 3. Traefik
Aggiungere in `dynamic_config.yml`, dentro le sezioni `http.routers` e `http.services` già presenti:

```yaml
http:
  routers:
    recapp:
      rule: Host(`recapp.alecloud.engineer`)
      entryPoints: [websecure]
      service: recapp-svc
      tls: { certResolver: letsencrypt }
    recapp-files:
      rule: Host(`recapp-files.alecloud.engineer`)
      entryPoints: [websecure]
      service: recapp-files-svc
      tls: { certResolver: letsencrypt }
  services:
    recapp-svc:
      loadBalancer:
        servers: [{ url: "http://recapp-demo-web:80" }]
    recapp-files-svc:
      loadBalancer:
        servers: [{ url: "http://recapp-demo-silo:9000" }]
```

## 4. Reset notturno
`crontab -e`:
```
0 4 * * * /percorso/RecApp/scripts/demo-reset.sh >> $HOME/recapp-reset.log 2>&1
```

## Accessi
- Studente demo: `marco.rossi@studenti.poliba.it` / `Password2026!`
- Admin `admin@poliba.it`: password in `.env.demo` sul server (`RECAPP_ADMIN_PASSWORD`). Non pubblicarla.

## Aggiornare
```bash
git pull && ./scripts/demo-deploy.sh
```
