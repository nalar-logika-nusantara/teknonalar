import './bootstrap';
import { createApp } from 'vue';
import { createRouter, createWebHistory } from 'vue-router';
import axios from 'axios';

import { authState } from './authState';
import App from './components/App.vue';
import Articles from './components/Articles.vue';
import { navigateSeo } from './composables/useSEO';

// Lazy load components for better performance
const Login = () => import('./components/Login.vue');
const Register = () => import('./components/Register.vue');
const ArticleForm = () => import('./components/ArticleForm.vue');
const ArticleDetail = () => import('./components/ArticleDetail.vue');
const About = () => import('./components/About.vue');
const AdminLogin = () => import('./components/AdminLogin.vue');
const ForgotPassword = () => import('./components/ForgotPassword.vue');
const VideoSection = () => import('./components/VideoSection.vue');
const MyArticles = () => import('./components/MyArticles.vue');
const PendingArticles = () => import('./components/PendingArticles.vue');
const UserManagement = () => import('./components/UserManagement.vue');
const GoogleCallback = () => import('./components/GoogleCallback.vue');
const NewsletterPage = () => import('./components/NewsletterPage.vue');

axios.defaults.baseURL = '/api';
axios.interceptors.request.use((config) => {
    const token = localStorage.getItem('token');
    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
});

const router = createRouter({
    history: createWebHistory(),
    scrollBehavior(to, from, savedPosition) {
        if (savedPosition) return savedPosition;
        return to.hash ? { el: to.hash, top: 96 } : { top: 0 };
    },
    routes: [
        { path: '/', component: Articles },
        { path: '/about', component: About },
        { path: '/news', component: Articles },
        { path: '/video', component: VideoSection },
        { path: '/tersimpan', component: Articles },
        { path: '/terpopuler', component: Articles },
        { path: '/login', component: Login },
        { path: '/forgot-password', component: ForgotPassword },
        { path: '/register', component: Register },
        { path: '/articles/new', component: ArticleForm, meta: { requiresAuth: true } },
        { path: '/articles/:id/edit', component: ArticleForm, props: true, meta: { requiresAuth: true } },
        { path: '/articles/:id([1-9][0-9]*)', component: ArticleDetail, props: true },
        { path: '/admin-login', component: AdminLogin },
        { path: '/my-articles', component: MyArticles, meta: { requiresAuth: true } },
        { path: '/admin', component: () => import('./components/AdminOverview.vue'), meta: { requiresAuth: true, review: true } },
        { path: '/admin/pending-articles', component: PendingArticles, meta: { requiresAuth: true, review: true } },
        { path: '/admin/edition', component: () => import('./components/AdminEdition.vue'), meta: { requiresAuth: true, requiresAdmin: true } },
        { path: '/admin/activity', component: () => import('./components/AdminActivity.vue'), meta: { requiresAuth: true, requiresAdmin: true } },
        { path: '/admin/users', component: UserManagement, meta: { requiresAuth: true, requiresAdmin: true } },
        { path: '/auth-google-callback', component: GoogleCallback },
        { path: '/newsletter', component: NewsletterPage },
        { path: '/:pathMatch(.*)*', component: () => import('./components/NotFound.vue') },
    ],
});

router.beforeEach(async (to, from) => {
    const portal = to.meta.requiresAdmin || to.meta.review;
    if (authState.isAuth && (portal || !from.matched.length)) {
        try {
            await authState.refresh();
        } catch {
            if (portal) return { path: '/admin-login', query: { unavailable: '1' } };
        }
    }
    if (to.meta.requiresAuth && !authState.isAuth) {
        return { path: portal ? '/admin-login' : '/login', query: { redirect: to.fullPath } };
    }
    if (portal && !authState.canReview) return { path: '/admin-login', query: { denied: '1' } };
    if (to.meta.requiresAdmin && !authState.isAdmin) return '/admin';
});

axios.defaults.headers.common.Accept = 'application/json';
axios.interceptors.response.use(response => response, error => {
    if (error.response?.status === 401 && authState.isAuth && !error.config?.url?.startsWith('/auth/')) {
        authState.logout();
        const route = router.currentRoute.value;
        if (route.meta.requiresAuth) router.replace({ path: '/login', query: { redirect: route.fullPath } });
    }
    return Promise.reject(error);
});

router.afterEach((to, from, failure) => {
    if (failure || (!from.matched.length && !to.redirectedFrom && document.querySelector('link[rel="canonical"]'))) return;
    if (to.path === from.path && /^\/articles\/\d+$/.test(to.path)) return;
    const names = { '/admin/edition': 'Redaksi dan iklan', '/admin': 'Portal admin', '/admin/activity': 'Aktivitas', '/login': 'Masuk', '/register': 'Daftar', '/admin-login': 'Masuk admin', '/video': 'Video', '/newsletter': 'Newsletter', '/forgot-password': 'Atur ulang kata sandi', '/my-articles': 'Artikel saya', '/admin/users': 'Kelola pengguna', '/admin/pending-articles': 'Verifikasi artikel', '/articles/new': 'Tulis artikel' };
    navigateSeo(to, names[to.path] ? names[to.path] + ' | TeknoNalar' : 'TeknoNalar');
});

const app = createApp(App).use(router);
router.isReady().then(() => app.mount('#app'));
