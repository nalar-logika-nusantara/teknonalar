import { mount, flushPromises } from '@vue/test-utils'
import { beforeEach, afterEach, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import axios from 'axios'
import AdminEdition from '../../resources/js/components/AdminEdition.vue'
import SearchPanel from '../../resources/js/components/SearchPanel.vue'
import Articles from '../../resources/js/components/Articles.vue'
import ArticleForm from '../../resources/js/components/ArticleForm.vue'
import ArticleDetail from '../../resources/js/components/ArticleDetail.vue'
import Login from '../../resources/js/components/Login.vue'
import GoogleCallback from '../../resources/js/components/GoogleCallback.vue'
import CoverImage from '../../resources/js/components/CoverImage.vue'
import MyArticles from '../../resources/js/components/MyArticles.vue'
import UserManagement from '../../resources/js/components/UserManagement.vue'
import { authState } from '../../resources/js/authState'
import { mediaPath, bookmarks, bookmarkNotice, undoBookmark } from '../../resources/js/editorial'
import { applySeo } from '../../resources/js/composables/useSEO'

vi.hoisted(() => {
    // Keep browser storage isolated from the Node process.
    const values = new Map()
    vi.stubGlobal('localStorage', {
        getItem: key => values.get(key) ?? null,
        setItem: (key,value) => values.set(key,String(value)),
        removeItem: key => values.delete(key),
        clear: () => values.clear(),
    })
})

const author = { name:'Penulis', id:5, is_admin:false }
const story = {
    id:4, title:'Judul', image_url:'/storage/article_images/a.jpg', content:'Isi artikel. '.repeat(15),
    category:'Teknologi', status:'published', user:author, user_id:5, created_at:'2026-01-28T00:00:00Z'
}
const page = {data:[story, { ...story, id:6, title:'Naskah lain' }], last_page:1, current_page:1, total:2}
let router, view, get, post
async function render(component, url, props = {}) {
    await router.push(url)
    await router.isReady()
    view = mount(component, {props, global:{plugins:[router]}})
    await flushPromises()
    return view
}
beforeEach(() => {
    localStorage.clear()
    bookmarks.value = []
    bookmarkNotice.value = null
    authState.login('sample', author)
    router = createRouter({ history:createMemoryHistory(), routes:[{path:'/:pathMatch(.*)*',component:{template:'<div />'}}] })
    get = vi.spyOn(axios,'get').mockResolvedValue({data:page})
    post = vi.spyOn(axios,'post').mockResolvedValue({data:{article:story}})
    URL.createObjectURL = vi.fn(() => 'blob:sample')
    URL.revokeObjectURL = vi.fn()
    HTMLDialogElement.prototype.showModal = vi.fn()
    HTMLDialogElement.prototype.close = vi.fn()
})
afterEach(() => {
    view?.unmount()
    sessionStorage.removeItem('tn-return')
    vi.restoreAllMocks()
    authState.logout()
})
it('exchanges the Google code with its OAuth state and returns to the requested page', async () => {
    sessionStorage.setItem('tn-return', '/my-articles')
    post.mockResolvedValueOnce({ data: { access_token: 'tekno-token', user: author } })

    await render(GoogleCallback, '/auth-google-callback?code=google-code&state=oauth-state')

    expect(post).toHaveBeenCalledWith('/auth/google/callback', { code: 'google-code', state: 'oauth-state' })
    expect(localStorage.getItem('token')).toBe('tekno-token')
    expect(router.currentRoute.value.fullPath).toBe('/my-articles')
})
it('shows a Google connectivity error and removes the OAuth parameters from the URL', async () => {
    const message = 'Server TeknoNalar gagal terhubung ke Google. Coba lagi atau masuk dengan email.'
    post.mockRejectedValueOnce({ response: { status: 503, data: { message } } })

    await render(GoogleCallback, '/auth-google-callback?code=google-code&state=oauth-state')

    expect(view.text()).toContain(message)
    expect(router.currentRoute.value.fullPath).toBe('/auth-google-callback')
    expect(view.get('a').attributes('href')).toBe('/login')
})
it('resolves legacy media URLs, preserves remote sources and recovers after image errors',async () => {
    expect(mediaPath('http://127.0.0.1:8000//storage/uploads/photo.jpg')).toBe('/storage/uploads/photo.jpg')
    expect(mediaPath('article_images/photo.jpg')).toBe('/storage/article_images/photo.jpg')
    expect(mediaPath('https://example.org/img.webp')).toBe('https://example.org/img.webp')
    await render(CoverImage,'/',{src:'/invalid.webp', category:'Cyber Security'})
    await view.get('img').trigger('error')
    expect(view.get('img').attributes('src')).toBe('/editorial/privasi.webp')
    await view.setProps({src:'/storage/uploads/new.png'})
    expect(view.get('img').attributes('src')).toBe('/storage/uploads/new.png')
})
it('keeps the home feed usable when the video request fails, slides and saves',async () => {
    get.mockImplementation(path => {
        if (path === '/videos') return Promise.reject(new Error('offline'))
        return Promise.resolve({data:path==='/articles/popular' ? [story] : page})
    })
    await render(Articles,'/')
    expect(view.get('h1').text()).toBe(story.title)
    await view.get('[aria-label="Sorotan berikutnya"]').trigger('click')
    expect(view.get('h1').text()).toBe('Naskah lain')
    await view.get('.save-button').trigger('click')
    expect(bookmarks.value).toEqual([6])
    expect(JSON.parse(localStorage.getItem('tn-saved'))).toEqual([6])
})
it('expands automatic topics and links each phrase to search', async () => {
    const tags = ['Mars', 'QRIS', 'Emoji', 'USB-C', 'GPS', 'Kabel Laut', 'Panel Surya']
    const data = tags.map((title,id) => ({...story, id, title}))
    get.mockImplementation(path => Promise.resolve({ data:path === '/articles' ? {...page,data} : [] }))
    await render(Articles,'/')
    const button = view.get('.more-topics')
    expect(button.attributes('aria-expanded')).toBe('false')
    await button.trigger('click')
    expect(button.attributes('aria-expanded')).toBe('true')
    expect(view.findAll('.hot-topics a').map(a => a.text())).toEqual(tags.map(t => '#'+t))
    expect(view.get('#other-topics a').attributes('href')).toBe('/news?q=Kabel+Laut')
})
it('renders headings and HTTPS references without treating submitted markup as HTML', async () => {
    const content = 'Pembuka\n\n## Subjudul\n\nSumber: NASA - https://science.nasa.gov/\n\nSumber: Uji - javascript:alert(1)\n\n<b>teks</b>'
    get.mockImplementation(path => Promise.resolve({data:path === '/articles/4' ? {...story,content} : page}))
    await render(ArticleDetail,'/articles/4',{id:'4'})
    expect(view.get('.prose-body h2').text()).toBe('Subjudul')
    expect(view.findAll('.prose-body a')).toHaveLength(1)
    expect(view.get('.references a').attributes('href')).toBe('https://science.nasa.gov/')
    expect(view.get('.prose-body').text()).toContain('<b>teks</b>')
})
it('keeps canonical links, social previews and structured data in sync across routes', () => {
    const robots = document.createElement('meta')
    robots.name = 'robots'
    document.head.append(robots)
    const seo = {title:'Cara kerja GPS', canonical:'https://teknonalar.test/articles/4',
        description:'Panduan GPS', image:'https://teknonalar.test/gps.webp',
        schema:{'@graph':[{'@type':'Article', author:{name:'Redaksi'}, articleSection:'Teknologi'}]}}
    applySeo(seo)
    applySeo(seo)
    expect(document.head.querySelectorAll('link[rel="canonical"]')).toHaveLength(1)
    expect(document.head.querySelector('meta[property="og:url"]').content).toBe(seo.canonical)
    expect(document.head.querySelector('meta[name="twitter:image"]').content).toBe(seo.image)
    expect(document.head.querySelectorAll('script[type="application/ld+json"]')).toHaveLength(1)
    expect(robots.content).toContain('max-image-preview:large')
    applySeo(null, 'Masuk')
    expect(robots.content).toContain('noindex')
    expect(document.head.querySelector('link[rel="canonical"], #page-schema, meta[property="og:url"]')).toBeNull()
    robots.remove()
})
it('allows crawlers to follow the next page and readers to append it in place', async () => {
    get.mockImplementation((path,options) => Promise.resolve({data:path === '/articles' ?
        {...page,current_page:options.params.page, last_page:3} : []}))
    await render(Articles, '/news?page=2')
    expect(get).toHaveBeenCalledWith('/articles', expect.objectContaining({params:expect.objectContaining({page:2})}))
    expect(view.get('a[rel="next"]').attributes('href')).toBe('/news?page=3')
    expect(view.get('a[rel="prev"]').attributes('href')).toBe('/news')
    await view.get('a[rel="next"]').trigger('click')
    await flushPromises()
    expect(view.find('a[rel="next"]').exists()).toBe(false)
})
it('searches the server when URL changes',async () => {
    await render(Articles,'/news?q=Rust')
    expect(get.mock.calls[0][1].params.q).toBe('Rust')
    await router.push('/news?category=Pemrograman')
    await flushPromises()
    expect(get.mock.calls.at(-1)[1].params.category).toBe('Pemrograman')
})
it('previews a local image and submits the file, never a blob URL', async () => {
    await render(ArticleForm,'/articles/new')
    await view.get('.title-field').setValue(story.title)
    await view.get('textarea').setValue(story.content)
    const file = new File(['image'],'cover.webp',{type:'image/webp'})
    const input = view.get('input[type=file]')
    Object.defineProperty(input.element, 'files', {value:[file]})
    await input.trigger('change')
    expect(view.get('img').attributes('src')).toBe('blob:sample')
    await view.get('img').trigger('load')
    await view.get('form').trigger('submit')
    await flushPromises()
    const [path, payload] = post.mock.calls[0]
    expect(path).toBe('/articles')
    expect(payload.get('image_file').name).toBe('cover.webp')
    expect(payload.has('image_url')).toBe(false)
    expect(localStorage.getItem('article_draft:5')).toBeNull()
})
it('retains the existing relative image on a text-only edit', async () => {
    get.mockResolvedValue({data:story})
    await render(ArticleForm,'/articles/4/edit',{id:'4'})
    await view.get('.title-field').setValue('Revisi artikel')
    await view.get('form').trigger('submit')
    const [path,payload] = post.mock.calls[0]
    expect(path).toBe('/articles/4')
    expect(payload.get('_method')).toBe('PUT')
    expect(payload.has('image_url')).toBe(false)
    expect(payload.has('image_file')).toBe(false)
})
it('rejects invalid images before posting', async () => {
    await render(ArticleForm,'/articles/new')
    const input = view.get('input[type=file]')
    Object.defineProperty(input.element,'files',{value:[new File(['bad'],'a.txt',{type:'text/plain'})]})
    await input.trigger('change')
    expect(view.get('[role=alert]').text()).toContain('5 MB')
    expect(post).not.toHaveBeenCalled()
})
it('renders the full article even if related content is unavailable',async () => {
    get.mockImplementation(path => {
        if (path==='/articles') return Promise.reject(new Error('offline'))
        return Promise.resolve({data:path==='/articles/4' ? story : {...page,data:[]}})
    })
    await render(ArticleDetail,'/articles/4',{id:'4'})
    expect(view.get('h1').text()).toBe(story.title)
    expect(view.get('.reader-cover').attributes('src')).toBe(story.image_url)
    expect(view.text()).toContain('Komentar')
})
it('validates approval feedback before rejection and opens the admin review',async () => {
    get.mockResolvedValue({data:{...page,data:[{...story,status:'pending'}]}})
    await render(MyArticles,'/admin/pending-articles',{review:true})
    await view.get('.manage-actions button').trigger('click')
    await flushPromises()
    const reject = [...document.querySelectorAll('dialog button')].find(b => b.textContent === 'Tolak')
    reject.click()
    await flushPromises()
    expect(document.querySelector('dialog [role=alert]').textContent).toContain('alasan')
    expect(post).not.toHaveBeenCalled()
})
it('does not offer account removal to the signed-in user',async () => {
    get.mockResolvedValue({data:{...page,data:[author]}})
    await render(UserManagement,'/admin/users')
    expect(view.text()).toContain('Penulis')
    expect(view.text()).not.toContain('Hapus')
})
it('returns to the requested internal route after sign-in',async () => {
    post.mockResolvedValue({data:{access_token:'sample',user:author}})
    await render(Login,'/login?redirect=/newsletter')
    await view.get('input[type=email]').setValue('reader@example.org')
    await view.get('input[type=password]').setValue('example')
    await view.get('form').trigger('submit')
    await flushPromises()
    expect(router.currentRoute.value.path).toBe('/newsletter')
})

it('shifts cards around a live sponsor and closes the gap on image failure', async () => {
    const ad = { slot:'home', image:'/example.webp', label:'Contoh', url:'https://example.org' }
    get.mockImplementation(path => Promise.resolve({ data: path === '/edition'
      ? { ads:[ad], highlights:[{...story,id:92,title:'Pilihan admin'}],topics:['Rust'] }
      : path === '/articles' ? page : [] }))
    await render(Articles,'/')
    expect(view.get('h1').text()).toBe('Pilihan admin')
    expect(view.get('.hot-topics a').text()).toBe('#Rust')
    expect(view.get('.story-grid').element.children[1].className).toBe('sponsor')
    await view.get('.sponsor img').trigger('error')
    expect(view.find('.sponsor').exists()).toBe(false)
    expect(view.findAll('.story-grid .story')).toHaveLength(2)
})
it('keeps the category lead distinct and sends sorting to the server', async () => {
    await render(Articles,'/?category=Teknologi')
    expect(view.get('.channel-lead h3').text()).toBe(story.title)
    expect(view.findAll('.story-grid .story')).toHaveLength(1)
    await view.get('.sort-order select').setValue('views')
    await flushPromises()
    expect(get.mock.calls.at(-1)[1].params.sort).toBe('views')
})

it('publishes ordered highlights, topics and the selected placement', async () => {
    const layout = {revision:3, highlights:[...page.data], topics:[], ads:[]}
    get.mockResolvedValue({data:layout})
    const put = vi.spyOn(axios,'put').mockResolvedValue({data:{...layout,revision:4}})
    post.mockResolvedValue({data:{url:'/storage/uploads/banner.webp'}})
    await render(AdminEdition, '/admin/edition')
    await view.get('[aria-label="Turunkan Judul"]').trigger('click')
    await view.get('[aria-label="Topik pilihan"]').setValue('Rust, AI')
    await view.get('.slot button').trigger('click')
    await view.get('.ad-form input[type=checkbox]').setValue(true)
    await view.get('.ad-form input:not([type])').setValue('Tes banner')
    await view.get('.ad-form input[type=url]').setValue('https://example.org')
    const input = view.get('input[type=file]')
    Object.defineProperty(input.element, 'files', {value:[new File(['image'],'banner.webp',{type:'image/webp'})]})
    await input.trigger('change')
    await flushPromises()
    await view.get('form').trigger('submit')
    await flushPromises()
    expect(put).toHaveBeenCalledWith('/admin/edition', {
      revision:3, highlights:[6,4], topics:['Rust','AI'], ads:[{
        slot:'home', enabled:true, label:'Tes banner', url:'https://example.org',
        image:'/storage/uploads/banner.webp', start:null, end:null
      }]
    })
    expect(view.text()).toContain('Perubahan tersimpan.')
})

it('filters weekly rankings on the server and labels each result', async () => {
    get.mockResolvedValue({data:[{ ...story, weekly_views_count: 99 }]})
    await render(Articles, '/terpopuler?category=Teknologi')
    expect(get.mock.calls[0][0]).toBe('/articles/popular')
    expect(get.mock.calls[0][1].params.category).toBe('Teknologi')
    expect(view.get('.story-rank').text()).toContain('01')
    expect(view.get('.weekly').text()).toContain('99 kali dibaca')
})
it('cancels stale previews and opens a full search even when preview fails', async () => {
    vi.useFakeTimers({toFake:['setTimeout','clearTimeout']})
    try {
        let resolveOld
        get.mockReturnValueOnce(new Promise(resolve => { resolveOld = resolve }))
        get.mockRejectedValueOnce(new Error('offline'))
        await render(SearchPanel, '/')
        const input = view.get('input')
        await input.setValue('Ru')
        await input.setValue('Rust')
        expect(get).not.toHaveBeenCalled()
        await vi.advanceTimersByTimeAsync(300)
        expect(get.mock.calls[0][1].params.q).toBe('Rust')
        await input.setValue('AI')
        expect(get.mock.calls[0][1].signal.aborted).toBe(true)
        await vi.advanceTimersByTimeAsync(300)
        resolveOld({data:page})
        await flushPromises()
        expect(view.findAll('.result')).toHaveLength(0)
        expect(view.get('[role=status]').text()).toContain('tidak tersedia')
        await view.get('form').trigger('submit')
        await flushPromises()
        expect(router.currentRoute.value.fullPath).toBe('/news?q=AI')
    } finally { vi.useRealTimers() }
})
it('previews matches, closes with Escape and ignores a single character', async () => {
    vi.useFakeTimers({toFake:['setTimeout','clearTimeout']})
    try {
        await render(SearchPanel, '/')
        const input = view.get('input')
        await input.setValue('A')
        await vi.advanceTimersByTimeAsync(300)
        expect(get).not.toHaveBeenCalled()
        await input.setValue('AI')
        await vi.advanceTimersByTimeAsync(300)
        expect(view.findAll('.result')).toHaveLength(2)
        expect(view.get('.result').attributes('href')).toBe('/articles/4')
        await input.trigger('keydown.esc')
        expect(view.emitted('close')).toHaveLength(1)
    } finally { vi.useRealTimers() }
})
it('undoes removing a saved item without reordering the collection', async () => {
    bookmarks.value = [4,6]
    get.mockResolvedValue({data:page.data})
    await render(Articles, '/tersimpan')
    await view.get('.save-button').trigger('click')
    expect(view.findAll('.story')).toHaveLength(1)
    expect(bookmarkNotice.value.removed).toBe(true)
    undoBookmark()
    await flushPromises()
    expect(view.findAll('.story')).toHaveLength(2)
    expect(JSON.parse(localStorage.getItem('tn-saved'))).toEqual([4,6])
})
it('remembers the article text size across visits', async () => {
    get.mockImplementation(path => Promise.resolve({data:path==='/articles/4' ? story : page}))
    await render(ArticleDetail,'/articles/4',{id:'4'})
    await view.get('[aria-label="Ukuran teks besar"]').trigger('click')
    expect(view.get('.prose-body').classes()).toContain('large')
    view.unmount()
    await render(ArticleDetail,'/articles/4',{id:'4'})
    expect(view.get('[aria-label="Ukuran teks besar"]').attributes('aria-pressed')).toBe('true')
})

it('pairs each weekly rank with its own photo and recovers a missing thumbnail', async () => {
    const list = Array.from({length:6}, (_,i) => ({
        ...story, id: i+10, preview_url: '/mini-'+i+'.webp', image_url: '/photo-'+i+'.jpg'
    }))
    get.mockImplementation(path => Promise.resolve({data:path === '/articles/popular' ? list : path === '/articles' ? page : []}))
    await render(Articles, '/')
    expect(view.findAll('.popular li')).toHaveLength(5)
    const second = view.findAll('.popular li')[1]
    expect(second.get('.rank').text()).toBe('02')
    expect(second.get('a').attributes('href')).toBe('/articles/11')
    const img = second.get('img')
    expect(img.attributes('src')).toBe('/mini-1.webp')
    await img.trigger('error')
    expect(img.attributes('src')).toBe('/photo-1.jpg')
    await img.trigger('error')
    expect(img.attributes('src')).toBe('/editorial/ponsel.webp')
    expect(view.get('.feature-link').attributes('href')).toBe('/articles/4')
    await view.get('.feature').trigger('keydown.left')
    expect(view.get('.feature-link').attributes('href')).toBe('/articles/6')
    expect(view.get('.slider').text()).toContain('02 / 02')
    expect(view.get('.popular-heading a').attributes('href')).toBe('/terpopuler')
    expect(view.get('.section-bar .all-stories').attributes('href')).toBe('/news')
})
it('keeps the hero and latest articles when the ranking request fails', async () => {
    get.mockImplementation(path => path === '/articles/popular' ? Promise.reject(new Error('offline')) : Promise.resolve({data: page}))
    await render(Articles, '/')
    expect(view.find('.popular').exists()).toBe(false)
    expect(view.find('.home-columns').exists()).toBe(false)
    expect(view.get('h1').text()).toBe(story.title)
    expect(view.get('.story h3').text()).toBe('Naskah lain')
})
