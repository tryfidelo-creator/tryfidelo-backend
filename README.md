# Tryfidelo Backend API

A complete, production-ready PHP REST API for the Tryfidelo multi-marketplace platform with authentication, role-based access control, and secure session management.

## 🚀 Quick Features

- **Authentication**: User registration, login, JWT tokens, password reset
- **Security**: HttpOnly cookies, bcrypt password hashing, CORS, CSRF protection
- **Database**: Supabase PostgreSQL with REST API integration
- **Email**: Gmail SMTP integration with transactional email templates
- **Roles**: Customer, Seller, Service Provider, Delivery Rider, Admin

## Prerequisites

- PHP 8.2+
- Composer
- Supabase account with PostgreSQL database
- Gmail account with app password

## Installation

### 1. Clone and Install Dependencies
```bash
git clone https://github.com/tryfidelo-creator/tryfidelo-backend.git
cd tryfidelo-backend
composer install
```

### 2. Configure Environment
Create `.env.local` with your credentials:
```env
APP_ENV=production
APP_DEBUG=false

# Supabase
SUPABASE_URL=https://your-project.supabase.co
SUPABASE_ANON_KEY=your_anon_key
SUPABASE_SERVICE_KEY=your_service_key

# JWT
JWT_SECRET=your_secret_key_minimum_32_chars
JWT_EXPIRY=86400

# Email (Gmail)
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USER=your_email@gmail.com
SMTP_PASSWORD=your_app_password
SMTP_FROM=noreply@tryfidelo.com

# CORS
ALLOWED_ORIGINS=http://localhost:5173,https://tryfidelo.com
```

### 3. Start Server
```bash
php -S localhost:8000
```

API available at: `http://localhost:8000/api`

## API Endpoints

### Authentication
- `POST /api/auth/register` - Register new user
- `POST /api/auth/login` - Login user  
- `POST /api/auth/logout` - Logout user
- `POST /api/auth/refresh` - Refresh JWT token
- `POST /api/auth/verify-email` - Verify email
- `POST /api/auth/forgot-password` - Request password reset
- `POST /api/auth/reset-password` - Reset password
- `POST /api/auth/seed` - Create demo users (dev only)

### User
- `GET /api/user/profile` - Get current user profile
- `PUT /api/user/password` - Update password
- `GET /api/users/{id}` - Get user by ID
- `GET /api/user/stats` - Get user statistics

### Health
- `GET /api/health` - API health check

## Authentication Flow

### Register
```bash
curl -X POST http://localhost:8000/api/auth/register \
  -H "Content-Type: application/json" \
  -d '{
    "email": "user@example.com",
    "password": "SecurePass123",
    "first_name": "John",
    "last_name": "Doe"
  }'
```

Response:
```json
{
  "success": true,
  "message": "Registration successful",
  "data": {
    "user_id": "uuid",
    "email": "user@example.com",
    "token": "eyJhbGciOiJIUzI1NiIs..."
  }
}
```

### Login
```bash
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "user@example.com",
    "password": "SecurePass123"
  }'
```

### Using Token
```bash
curl -H "Authorization: Bearer {token}" \
  http://localhost:8000/api/user/profile
```

## Demo Users

Seed endpoint creates test users:
```bash
curl -X POST http://localhost:8000/api/auth/seed
```

| Email | Password | Role |
|-------|----------|------|
| customer@demo.com | DemoPass123 | customer |
| seller@demo.com | DemoPass123 | seller |
| provider@demo.com | DemoPass123 | service_provider |
| rider@demo.com | DemoPass123 | delivery_rider |
| admin@demo.com | DemoPass123 | admin |

## Project Structure

```
app/
├── controllers/AuthController.php    # Auth logic
├── config/
│   ├── Database.php                  # DB abstraction
│   └── SupabaseAPI.php               # REST client
└── utils/
    ├── JWT.php                       # Token handling
    ├── Email.php                     # Email sending
    ├── Request.php                   # Request parsing
    ├── Response.php                  # JSON responses
    └── Router.php                    # URL routing

public/index.php                      # Entry point
vendor/                               # Dependencies
.env.local                            # Configuration
.gitignore                            # Git ignore rules
```

## Security

- ✅ Passwords hashed with bcrypt (cost: 12)
- ✅ JWT tokens with expiration
- ✅ HttpOnly secure cookies
- ✅ CORS middleware
- ✅ CSRF protection (SameSite cookies)
- ✅ Input validation
- ✅ SQL injection prevention
- ✅ Email verification required

## Token Refresh

Tokens expire after 24 hours. Frontend automatically refreshes 5 minutes before expiration:

```bash
curl -X POST http://localhost:8000/api/auth/refresh \
  -H "Authorization: Bearer {old_token}"
```

## Error Responses

```json
{
  "success": false,
  "message": "Invalid email or password",
  "errors": null
}
```

HTTP Status Codes:
- 200 - Success
- 201 - Created
- 400 - Bad Request
- 401 - Unauthorized
- 403 - Forbidden
- 409 - Conflict (duplicate)
- 422 - Validation Error
- 500 - Server Error

## Environment Variables

| Variable | Description | Required |
|----------|-------------|----------|
| APP_ENV | App environment (development/production) | Yes |
| APP_DEBUG | Debug mode | Yes |
| SUPABASE_URL | Supabase project URL | Yes |
| SUPABASE_ANON_KEY | Supabase anon key | Yes |
| SUPABASE_SERVICE_KEY | Supabase service key | Yes |
| JWT_SECRET | Secret for JWT signing | Yes |
| JWT_EXPIRY | Token expiry in seconds | Yes |
| SMTP_HOST | SMTP server host | Yes |
| SMTP_PORT | SMTP port | Yes |
| SMTP_USER | SMTP username | Yes |
| SMTP_PASSWORD | SMTP password | Yes |
| SMTP_FROM | Email from address | Yes |
| ALLOWED_ORIGINS | CORS origins (comma-separated) | Yes |

## Dependencies

```json
{
  "firebase/php-jwt": "^6.8",
  "phpmailer/phpmailer": "^6.8",
  "vlucas/phpdotenv": "^5.5"
}
```

## Database Schema

### Users Table
```sql
- id (UUID, primary key)
- email (unique)
- password_hash (bcrypt)
- first_name
- last_name
- role (customer, seller, service_provider, delivery_rider, admin)
- status (active, suspended, deleted)
- email_verified (boolean)
- account_locked (boolean)
- failed_login_attempts (integer)
- last_login_at (timestamp)
- created_at (timestamp)
- updated_at (timestamp)
```

## Development

### Run Syntax Check
```bash
php -l app/controllers/AuthController.php
php -l app/config/Database.php
```

### Check Endpoints
```bash
# Health check
curl http://localhost:8000/api/health

# Register user
curl -X POST http://localhost:8000/api/auth/register \
  -H "Content-Type: application/json" \
  -d '{"email":"test@example.com","password":"Pass123","first_name":"Test"}'

# Login
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"test@example.com","password":"Pass123"}'
```

## Production Deployment

1. Set `APP_ENV=production` and `APP_DEBUG=false`
2. Use strong `JWT_SECRET` (minimum 32 random characters)
3. Configure HTTPS (required for secure cookies)
4. Set proper `ALLOWED_ORIGINS`
5. Use environment-specific database credentials
6. Enable HTTPS-only cookies

## Troubleshooting

### Database Connection Failed
```bash
# Test REST API connectivity
curl -H "apikey: $SUPABASE_ANON_KEY" \
  https://your-project.supabase.co/rest/v1/users?select=id.count()
```

### Email Not Sending
- Check Gmail app password (not regular password)
- Verify SMTP credentials in `.env.local`
- Check logs in `storage/logs`
- Gmail requires "Less secure app access" enabled

### Token Invalid
- Token expires after 24 hours
- Frontend should refresh automatically
- Check JWT_SECRET matches between backend and frontend
- Verify token in Authorization header format: `Bearer {token}`

## Support

For issues, please open an issue on GitHub:  
https://github.com/tryfidelo-creator/tryfidelo-backend

## License

MIT

## Author

Tryfidelo Creator <tryfidelo@gmail.com>

```bash
composer start
```

Server runs at: `http://localhost:8000`

## 📁 Project Structure

```
fidelo-backend/
├── app/
│   ├── config/
│   │   └── Database.php          # Database connection & queries
│   ├── controllers/
│   │   ├── AuthController.php    # Authentication endpoints
│   │   └── UserController.php    # User management
│   ├── middleware/
│   │   ├── AuthMiddleware.php    # JWT verification
│   │   └── CorsMiddleware.php    # CORS handling
│   ├── models/
│   │   ├── Model.php             # Base model class
│   │   └── User.php              # User model
│   ├── routes/
│   │   └── api.php               # API route definitions
│   ├── utils/
│   │   ├── Email.php             # Email notifications
│   │   ├── JWT.php               # Token handling
│   │   ├── Request.php           # Request helper
│   │   ├── Response.php          # Response formatter
│   │   └── Router.php            # Request routing
│   └── validators/               # Input validation
├── database/
│   ├── schema.sql                # Complete database schema
│   └── migrations/               # Database migrations
├── public/
│   └── index.php                 # Application entry point
├── storage/
│   └── logs/                     # Application logs
├── composer.json                 # Dependencies
├── .env.local                    # Environment configuration
├── bootstrap.php                 # Application bootstrap
├── SETUP_GUIDE.md               # Detailed setup guide
└── README.md                     # This file
```

## 🔐 Authentication Flow

### Registration
```bash
POST /api/auth/register
Content-Type: application/json

{
  "email": "user@example.com",
  "password": "SecurePassword123!",
  "first_name": "John",
  "last_name": "Doe"
}
```

### Login
```bash
POST /api/auth/login
Content-Type: application/json

{
  "email": "user@example.com",
  "password": "SecurePassword123!"
}
```

### Using the Token
```bash
GET /api/users/profile
Authorization: Bearer token_here
```

## 💾 Database

The database includes:
- 20+ tables for complete marketplace functionality
- Automatic notification triggers on all major events
- 40+ performance indexes
- UUID primary keys
- JSONB flexible data storage
- Audit logging

See `SETUP_GUIDE.md` for complete database schema documentation.

## 📧 Email System

PHPMailer SMTP integration with professional HTML templates for:
- Email verification
- Password reset
- Account notifications
- Booking updates

## 🔑 Security Features

- Bcrypt password hashing
- JWT token authentication
- Prepared statements (SQL injection prevention)
- CORS configuration
- Input validation & sanitization
- Audit logging

## 🚦 API Endpoints

Base URL: `http://localhost:8000/api`

### Auth
- `POST /auth/register` - Register new account
- `POST /auth/login` - Login user
- `POST /auth/verify-email` - Verify email token
- `POST /auth/forgot-password` - Request password reset
- `POST /auth/reset-password` - Complete password reset

More endpoints coming...

## 🧪 Testing Connection

```bash
composer start
# Server runs on http://localhost:8000
```

## API Endpoints

### Authentication
- `POST /api/auth/register` - Register new user
- `POST /api/auth/login` - Login user
- `POST /api/auth/logout` - Logout
- `POST /api/auth/refresh` - Refresh JWT token

### Users
- `GET /api/users/{id}` - Get user profile
- `GET /api/user/profile` - Get authenticated user profile
- `PATCH /api/user/profile` - Update profile
- `PATCH /api/user/password` - Change password
- `GET /api/user/stats` - Get user statistics

## JWT Authentication

Include token in Authorization header:
```
Authorization: Bearer <token>
```

## Database Schema

See `database/schema.sql` for full schema setup.
