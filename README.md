# Vybe

Vybe is een socialmediaplatform gebouwd met PHP en MySQL, geïnspireerd door Instagram. Gebruikers kunnen foto's delen, stories plaatsen, andere gebruikers volgen, berichten versturen en reageren op content. Het verschil tussen Vybe en Instagram, is dat Instagram je data gebruikt om advertenties te verkopen en om hun algoritmes te gebruiken. Vybe is voor natuurlijke connecties. Vybe is een Europees en veilig alternatief voor de grote Amerikaanse tech-bedrijven. 

## Features

- Gebruikersaccounts
- Foto-posts
- Stories (24 uur)
- Likes en reacties
- Privéberichten
- Notificaties
- Openbare en privéaccounts
- Adminpaneel

## Tech Stack

- PHP
- MySQL
- JavaScript
- HTML/CSS
- (Apache)

## Projectstructuur

```py
public/      # Frontend
backend/     # Backend logic
sql/         # Database
```

## Installatie

1. Clone de repository
2. Maak een MySQL-database aan
3. Importeer `sql/schema.sql`
4. Maak een `.env` bestand aan

```env
DB_HOST=localhost
DB_NAME=vybe
DB_USER=root
DB_PASS=password

ADMIN_SECRET=your-secret
UPLOAD_MAX_SIZE=5242880
```
Aanbeveling: houd ```UPLOAD_MAX_SIZE=524288```, dit is het aanbevolen maximum

5. Start Apache en MySQL
6. Open de website in je browser

## Team

| Naam |
|--------|
| Asser | 
| Jack | 
| Pepijn | 
| Menno |
| Elika |
| Milan |

## Licentie

Educatief project.