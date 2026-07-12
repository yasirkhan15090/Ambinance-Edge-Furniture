# System Architecture: Ambiance Edge

## 🏗️ Structural Overview
The project follows a modular, MVC-lite architecture designed for maximum performance and horizontal scaling.

### 📁 Directory Map
- `/admin`: Management dashboard for inventory and orders.
- `/api`: REST-lite endpoints for uploads and authentication.
- `/config`: Database and environment configurations.
- `/includes`: Core functions, security layer, and AI logic.
- `/assets`: Minified CSS, PWA assets, and optimized JS.

## 🔐 Security Architecture
1. **Input Layer**: Strict MIME validation for uploads (`api-upload.php`) and CSRF tokens on all POST fields.
2. **Auth Layer**: BCrypt hashing (Cost: 12) for all passwords. Plain-text comparisons are strictly forbidden.
3. **Session Layer**: 24-hour token rotation and HttpOnly cookies.

## ⚡ Performance Patterns
- **Query Batching**: Avoids N+1 patterns by fetching related data (e.g., subcategories) in single optimized queries.
- **Image Strategy**: Automated WebP detection with lazy loading and responsive `srcset`.
- **Caching**: Service Worker handles offline caching of static assets and critical fonts.

## 🤖 AI Recommendation Logic
The `RecommendationEngine` class analyzes order weightage per category to predict user interest. It falls back to a weighted global trending algorithm (Rating + Frequency) for guest users.
