FROM node:24-alpine

# node_modules liegt im Container in einem eigenen Volume (siehe compose.yaml).
# Das Verzeichnis gehört hier schon der Host-UID; Docker übernimmt den Eigentümer
# beim ersten Anlegen des Volumes, damit npm als normaler Benutzer schreiben darf.
ARG UID=1000
ARG GID=1000
RUN mkdir -p /app/frontend/node_modules && chown -R ${UID}:${GID} /app
