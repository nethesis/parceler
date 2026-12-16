# Frontend build, copied into the php image for the Vite manifest and into the nginx image to serve the files
FROM node:26.15.0-alpine AS production
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci
COPY vite.config.ts tsconfig.json ./
COPY resources resources
RUN npm run build
