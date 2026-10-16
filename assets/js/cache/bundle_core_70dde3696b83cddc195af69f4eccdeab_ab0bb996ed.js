if(typeof window.CookieConsent==="undefined"){window.CookieConsent={cookieName:"lavdin_cookies",expiryDays:182,isBound:false,init:function(){const consent=this.getConsent();if(consent){this.applyPreferences(consent.choices);}else{if(!document.getElementById("lavdin-booter")){this.showBanner();}}
this.bindEvents();},showBanner:function(){setTimeout(()=>{const banner=document.getElementById("cookieBanner");if(banner){if(document.querySelector(".admin-live-editor")){banner.style.bottom="120px";}
banner.style.display="flex";banner.style.opacity="";banner.style.visibility="";setTimeout(()=>banner.classList.add("active"),50);}},50);},hideBanner:function(){const banner=document.getElementById("cookieBanner");if(banner){banner.classList.remove("active");setTimeout(()=>{banner.style.display="none";},600);}},bindEvents:function(){if(this.isBound)return;document.addEventListener("lavdin:pageLoading",()=>{const banner=document.getElementById("cookieBanner");if(banner){banner.classList.remove("active");banner.style.opacity='0';banner.style.visibility='hidden';}});document.addEventListener("lavdin:pageLoaded",()=>{if(!this.getConsent()){this.showBanner();}});document.addEventListener("click",(e)=>{if(e.target.closest("#rejectOptionalCookies")||e.target.closest("#rejectOptionalCookiesModal")){e.preventDefault();this.setConsent({functional:true,analytical:false,marketing:false});this.hideBanner();if(typeof bootstrap!=="undefined"&&bootstrap.Modal){const modalEl=document.getElementById("cookieSettingsModal");if(modalEl)bootstrap.Modal.getInstance(modalEl)?.hide();}}
if(e.target.closest("#acceptAllCookies")||e.target.closest("#acceptAllCookiesModal")){e.preventDefault();this.setConsent({functional:true,analytical:true,marketing:true,});this.hideBanner();if(e.target.closest("#acceptAllCookiesModal")&&typeof bootstrap!=="undefined"&&bootstrap.Modal){const modalEl=document.getElementById("cookieSettingsModal");if(modalEl)bootstrap.Modal.getInstance(modalEl)?.hide();}}
if(e.target.closest("#saveCookieSettings")){e.preventDefault();const analyticalCb=document.getElementById("cookieAnalytical");const marketingCb=document.getElementById("cookieMarketing");this.setConsent({functional:true,analytical:analyticalCb?analyticalCb.checked:false,marketing:marketingCb?marketingCb.checked:false,});this.hideBanner();if(typeof bootstrap!=="undefined"&&bootstrap.Modal){const modalEl=document.getElementById("cookieSettingsModal");if(modalEl){const modalInstance=bootstrap.Modal.getInstance(modalEl);if(modalInstance)modalInstance.hide();}}}});document.addEventListener("show.bs.modal",(e)=>{if(e.target.id==="cookieSettingsModal"){this.hideBanner();}});document.addEventListener("hidden.bs.modal",(e)=>{if(e.target.id==="cookieSettingsModal"){if(!this.getConsent()){this.showBanner();}}});this.isBound=true;},setConsent:function(choices){const date=new Date();date.setTime(date.getTime()+24*this.expiryDays*60*60*1000);const expires="expires="+date.toUTCString();const consentData=JSON.stringify({version:"1.0",choices:choices,timestamp:new Date().getTime(),});const hostname=window.location.hostname;let domainString="";if(!/^[0-9\.]+$/.test(hostname)&&hostname!=='localhost'){const parts=hostname.split('.');if(parts.length>=2){domainString="domain=."+parts.slice(-2).join('.')+";";}}
document.cookie=`${this.cookieName}=${btoa(consentData)};${expires};${domainString}path=/;SameSite=Lax`;const consentSimple=`v1|analytics:${choices.analytical ? '1' : '0'}|marketing:${choices.marketing ? '1' : '0'}`;document.cookie=`lavdin_consent=${encodeURIComponent(consentSimple)};${expires};${domainString}path=/;SameSite=Lax`;this.applyPreferences(choices);},getConsent:function(){const namePrefix=this.cookieName+"=";const cookies=document.cookie.split(";");for(let i=0;i<cookies.length;i++){let cookie=cookies[i].trim();if(cookie.indexOf(namePrefix)===0){try{const encodedData=cookie.substring(namePrefix.length);return JSON.parse(atob(encodedData));}catch(err){console.warn("Lavdin Cookie parse error:",err);return null;}}}
return null;},applyPreferences:function(choices){if(typeof window.gtag==="function"){window.gtag("consent","update",{ad_storage:choices.marketing?"granted":"denied",ad_user_data:choices.marketing?"granted":"denied",ad_personalization:choices.marketing?"granted":"denied",analytics_storage:choices.analytical?"granted":"denied",});}
window.dataLayer=window.dataLayer||[];window.dataLayer.push({event:'lavdin_consent_update',analytics_consent:!!choices.analytical,marketing_consent:!!choices.marketing});if(choices.analytical&&typeof window.initAnalytics==="function"){window.initAnalytics();}
if(choices.marketing&&typeof window.initMarketing==="function"){window.initMarketing();}}};if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",()=>window.CookieConsent.init());}else{window.CookieConsent.init();}};function initLazyCss(){document.querySelectorAll('link[media="print"].lazy-css').forEach(function(link){"use strict";link.media="all";});const gfonts=document.getElementById("google-fonts-css");if(gfonts)gfonts.media="all";const fa=document.getElementById("fa-css");if(fa)fa.media="all";}
if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",initLazyCss);}else{initLazyCss();}
window.addEventListener("lavdin:pageLoaded",initLazyCss);;window.LavdinToast={show:function(message,type='info'){const containerId='lavdin-toast-container';let container=document.getElementById(containerId);if(!container){container=document.createElement('div');container.id=containerId;container.style.position='fixed';container.style.bottom='20px';container.style.right='20px';container.style.zIndex='9999';container.style.display='flex';container.style.flexDirection='column';container.style.gap='10px';document.body.appendChild(container);}
const toast=document.createElement('div');let bgColor='#3b82f6';if(type==='success')bgColor='#10b981';else if(type==='error')bgColor='#ef4444';else if(type==='warning')bgColor='#f59e0b';toast.style.background=bgColor;toast.style.color='#fff';toast.style.padding='12px 20px';toast.style.borderRadius='8px';toast.style.boxShadow='0 4px 12px rgba(0,0,0,0.15)';toast.style.fontFamily='Inter, sans-serif';toast.style.fontSize='14px';toast.style.fontWeight='500';toast.style.opacity='0';toast.style.transform='translateY(20px)';toast.style.transition='all 0.3s ease';toast.innerText=message;container.appendChild(toast);setTimeout(()=>{toast.style.opacity='1';toast.style.transform='translateY(0)';},10);setTimeout(()=>{toast.style.opacity='0';toast.style.transform='translateY(20px)';setTimeout(()=>{toast.remove();},300);},3000);},success:function(msg){this.show(msg,'success');},error:function(msg){this.show(msg,'error');},warning:function(msg){this.show(msg,'warning');},showInfo:function(msg){this.show(msg,'info');},info:function(msg){this.show(msg,'info');}};;(function(){"use strict";const isSameOrigin=(target)=>{try{const urlStr=target instanceof Request?target.url:target instanceof URL?target.href:String(target);if(!/^(https?:)?\/\//i.test(urlStr))return true;return(new URL(urlStr,window.location.href).origin===window.location.origin);}catch(err){return false;}};const getGlobalCsrfToken=()=>{return(window.LAVDIN_CSRF||window.APP_CSRF||document.querySelector('meta[name="csrf-token"]')?.content||"");};const setGlobalCsrfToken=(token)=>{if(!token)return;window.csrfToken=token;window.csrf_token=token;window.csrf=token;const metaTag=document.querySelector('meta[name="csrf-token"]');if(metaTag)metaTag.setAttribute("content",token);};const originalFetch=window.fetch;window.fetch=async(...args)=>{let[resource,options={}]=args;if(isSameOrigin(resource)){let method="GET";if(resource instanceof Request){method=resource.method;}else if(options.method){method=options.method;}
method=method.toUpperCase();const needsCsrf=["POST","PUT","DELETE","PATCH"].includes(method);const csrfToken=getGlobalCsrfToken();if(resource instanceof Request){const newHeaders=new Headers(resource.headers);if(!newHeaders.has("X-Requested-With")){newHeaders.append("X-Requested-With","XMLHttpRequest");}
if(needsCsrf&&csrfToken&&!newHeaders.has("X-CSRF-Token")){newHeaders.append("X-CSRF-Token",csrfToken);}
try{resource=new Request(resource,{headers:newHeaders});}catch(err){console.warn("[Fetch CSRF] Could not re-wrap Request, attempting direct header append.",);try{resource.headers.append("X-Requested-With","XMLHttpRequest");if(needsCsrf&&csrfToken)
resource.headers.append("X-CSRF-Token",csrfToken);}catch(e){}}}else{options.headers=new Headers(options.headers||{});if(!options.headers.has("X-Requested-With")){options.headers.append("X-Requested-With","XMLHttpRequest");}
if(needsCsrf&&csrfToken&&!options.headers.has("X-CSRF-Token")){options.headers.append("X-CSRF-Token",csrfToken);}}}
const response=await originalFetch(resource,options);if(isSameOrigin(resource)){try{const newToken=response.headers.get("X-CSRF-Token");if(newToken){setGlobalCsrfToken(newToken);}}catch(err){}}
return response;};const setupJQueryAjax=()=>{if(!window.jQuery)return false;window.jQuery.ajaxSetup({beforeSend:function(xhr,settings){if(!settings.crossDomain){xhr.setRequestHeader("X-Requested-With","XMLHttpRequest");const method=(settings.type||"GET").toUpperCase();if(["POST","PUT","DELETE","PATCH"].includes(method)){const token=getGlobalCsrfToken();if(token){xhr.setRequestHeader("X-CSRF-Token",token);}}}},});return true;};if(!setupJQueryAjax()){document.addEventListener("DOMContentLoaded",setupJQueryAjax);}
window.addEventListener("lavdin:pageLoaded",setupJQueryAjax);})();;function initLavdinConfig(){const el=document.getElementById('lavdinGlobalConfig')
if(!el)return
window.LAVDIN_NONCE=el.getAttribute('data-nonce')||''
window.IS_LOGGED_IN=el.getAttribute('data-logged-in')==='true'
window.USER_ROLE=el.getAttribute('data-user-role')||''
window.LAVDIN_FORCE_DARK_THEME=el.getAttribute('data-force-dark')==='true'
window.LAVDIN_FORCE_LIGHT_THEME=el.getAttribute('data-force-light')==='true'
if(el.hasAttribute('data-pusher-key')){window.LAVDIN_PUSHER={key:el.getAttribute('data-pusher-key'),cluster:el.getAttribute('data-pusher-cluster'),channel:el.getAttribute('data-pusher-channel'),notificationsChannel:el.getAttribute('data-pusher-notifications-channel'),beamsInstanceId:el.getAttribute('data-pusher-beams-instance-id')||null,userId:el.getAttribute('data-user-id')||null,companyId:el.getAttribute('data-company-id')||null}}}
window.LavdinHelpers={escapeHtml:function(unsafe){if(!unsafe)return''
return String(unsafe).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;')},showAlert:function(id,msg,type){const el=document.getElementById(id)
if(!el)return
const icon=type==='success'?'fa-check-circle':'fa-exclamation-triangle'
const color=type==='success'?'#3b82f6':'#ef4444'
const bg=type==='success'?'rgba(59,130,246,0.08)':'rgba(239,68,68,0.08)'
const safeMsg=window.LavdinHelpers.escapeHtml(msg)
el.innerHTML=`<div class="d-flex align-items-center gap-2 p-3 mb-3" style="background:${bg};border:1px solid ${color}22;border-radius: 3px;">

      <i class="fas ${icon}" style="color:${color}"></i>

      <span class="fw-bold small" style="color:${color}">${safeMsg}</span>

  </div>`
el.style.display='block'
setTimeout(()=>{el?.style&&(el.style.opacity='0')
setTimeout(()=>{if(el){el.style.display='none'
el.style.opacity='1'}},400)},5000)},clearErrors:function(form){if(!form)return
form.querySelectorAll('input').forEach(i=>(i.style.borderColor=''))
form.querySelectorAll('.invalid-feedback').forEach(f=>{f.textContent=''
f.style.display='none'})},showFieldErrors:function(errors,prefix=''){Object.entries(errors).forEach(([field,msg])=>{const errEl=document.getElementById('err_'+prefix+field)
const inputId=prefix+
field.replace('current_password','pw_current').replace('new_password','pw_new').replace('confirm_password','pw_confirm')
const input=document.getElementById(inputId)
if(errEl){errEl.textContent=msg
errEl.style.display='block'}
if(input)input.style.borderColor='#ef4444'})},setBtnLoading:function(btn,loading){if(!btn)return
const text=btn.querySelector('.btn-text'),spinner=btn.querySelector('.btn-spinner')
btn.disabled=loading
if(text)text.classList.toggle('d-none',loading)
if(spinner)spinner.classList.toggle('d-none',!loading)},apiCall:async function(url,action,data){const csrf=document.querySelector('meta[name="csrf-token"]')?.content||''||document.querySelector('meta[name="csrf-token"]')?.content||''||document.querySelector('meta[name="csrf-token"]')?.content||''||''
const body={action,csrf_token:csrf,...data}
const res=await fetch(url,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)})
return res.json()}}
window.LavdinToast={show:function(message,type='info'){const containerId='lavdin-toast-container'
let container=document.getElementById(containerId)
if(!container){container=document.createElement('div')
container.id=containerId
container.style.position='fixed'
container.style.bottom='20px'
container.style.right='20px'
container.style.zIndex='9999'
container.style.display='flex'
container.style.flexDirection='column'
container.style.gap='10px'
document.body.appendChild(container)}
const toast=document.createElement('div')
let bgColor='#3b82f6'
if(type==='success')bgColor='#10b981'
else if(type==='error')bgColor='#ef4444'
else if(type==='warning')bgColor='#f59e0b'
toast.style.background=bgColor
toast.style.color='#fff'
toast.style.padding='12px 20px'
toast.style.borderRadius='8px'
toast.style.boxShadow='0 4px 12px rgba(0,0,0,0.15)'
toast.style.fontFamily='Inter, sans-serif'
toast.style.fontSize='14px'
toast.style.fontWeight='500'
toast.style.opacity='0'
toast.style.transform='translateY(20px)'
toast.style.transition='all 0.3s ease'
toast.innerText=message
container.appendChild(toast)
setTimeout(()=>{toast.style.opacity='1'
toast.style.transform='translateY(0)'},10)
setTimeout(()=>{toast.style.opacity='0'
toast.style.transform='translateY(20px)'
setTimeout(()=>{toast.remove()},300)},3000)},success:function(msg){this.show(msg,'success')},error:function(msg){this.show(msg,'error')},warning:function(msg){this.show(msg,'warning')},showInfo:function(msg){this.show(msg,'info')},info:function(msg){this.show(msg,'info')}};(function(){'use strict'
if(window._lavdinTimeFormatEnforced)return
window._lavdinTimeFormatEnforced=true
const originalToLocaleTimeString=Date.prototype.toLocaleTimeString
const originalToLocaleString=Date.prototype.toLocaleString
const enforce24h=(options={})=>{if(options.hour12===undefined)options.hour12=false
return options}
Date.prototype.toLocaleTimeString=function(locales='sk-SK',options){return originalToLocaleTimeString.call(this,locales,enforce24h(options))}
Date.prototype.toLocaleString=function(locales='sk-SK',options){return originalToLocaleString.call(this,locales,enforce24h(options))}})()
if('serviceWorker'in navigator){window.addEventListener('load',()=>{navigator.serviceWorker.register('/sw.js').catch(err=>{console.warn('SW registration failed:',err)})})}
window.LavdinUI=(()=>{let isHeaderScrollBound=false
let revealObserver=null
const toggleSidebar=(forceClose=false)=>{const sidebar=document.getElementById('sidebar')||document.getElementById('editModeSidebar')
const backdrop=document.getElementById('sidebarMask')||document.getElementById('nav-backdrop')
const navMenu=document.getElementById('lavdin-nav-menu')||document.getElementById('main-nav')
const navToggle=document.getElementById('nav-toggle')
const sidebarToggleMobile=document.getElementById('sidebarToggleMobile')
const sidebarToggle=document.getElementById('sidebarToggle')
if(sidebar){const isOpen=sidebar.classList.contains('show')||sidebar.classList.contains('dashboard-sidebar-show')
if(forceClose||isOpen){sidebar.classList.remove('show','dashboard-sidebar-show')
if(backdrop)backdrop.classList.remove('show','active')
document.body.classList.remove('sidebar-open')
document.documentElement.style.overflow=''
if(sidebarToggleMobile)sidebarToggleMobile.classList.remove('active')
if(sidebarToggle)sidebarToggle.classList.remove('active')
if(navToggle)navToggle.classList.remove('active')}else{sidebar.classList.add('show','dashboard-sidebar-show')
if(backdrop)backdrop.classList.add('show','active')
document.body.classList.add('sidebar-open')
document.documentElement.style.overflow='hidden'
if(sidebarToggleMobile)sidebarToggleMobile.classList.add('active')
if(sidebarToggle)sidebarToggle.classList.add('active')
if(navToggle)navToggle.classList.add('active')}}else if(navMenu){const isOpen=navMenu.classList.contains('show-menu')||navMenu.classList.contains('nav-open')
if(forceClose||isOpen){navMenu.classList.remove('show-menu','nav-open')
navMenu.classList.add('nav-close')
if(backdrop)backdrop.classList.remove('show','active')
if(navToggle){navToggle.setAttribute('aria-expanded','false')
navToggle.classList.remove('active')}
document.documentElement.style.overflow=''}else{navMenu.classList.add('show-menu','nav-open')
navMenu.classList.remove('nav-close')
if(backdrop)backdrop.classList.add('active')
if(navToggle){navToggle.setAttribute('aria-expanded','true')
navToggle.classList.add('active')}
document.documentElement.style.overflow='hidden'}}}
return{toggleSidebar:toggleSidebar,initReveals:()=>{if(!revealObserver){revealObserver=new IntersectionObserver((entries,obs)=>{entries.forEach(entry=>{if(entry.isIntersecting){let delay=parseInt(entry.target.dataset.delay||0,10)
if(!delay){const classNameStr=typeof entry.target.className==='string'?entry.target.className:entry.target.className.baseVal||''
const match=classNameStr.match(/animate-delay-(\d+)/)
if(match)delay=parseInt(match[1],10)}
const revealAction=()=>{entry.target.classList.add('active','revealed')}
if(delay>0){setTimeout(revealAction,delay)}else{requestAnimationFrame(()=>requestAnimationFrame(revealAction))}
obs.unobserve(entry.target)}})},{threshold:0.08,rootMargin:'0px 0px -40px 0px'})}
const targetSelector='.reveal:not(.active), .reveal-up:not(.active), .reveal-down:not(.active), .reveal-left:not(.active), .reveal-right:not(.active)'
document.querySelectorAll(targetSelector).forEach(el=>revealObserver.observe(el))},initHeader:()=>{const updateProgress=header=>{if(!header||!header.classList.contains('lv-header--public'))return
const max=document.documentElement.scrollHeight-window.innerHeight
const progress=max>0?Math.min(1,Math.max(0,window.scrollY / max)):0
header.style.setProperty('--lv-progress',progress.toFixed(4))}
const detectTone=header=>{if(!header)return
if(!header.classList.contains('lv-header--overlay')){header.classList.remove('is-on-dark')
return}
if(header.classList.contains('sticky')||!document.elementsFromPoint)return
const y=header.getBoundingClientRect().bottom+6
const target=document.elementsFromPoint(window.innerWidth / 2,y).find(el=>!header.contains(el))
let dark=false
for(let node=target;node&&node.nodeType===1;node=node.parentElement){const cs=window.getComputedStyle(node)
const m=cs.backgroundColor.match(/rgba?\(([^)]+)\)/)
if(m){const p=m[1].split(/[\s,\/]+/).filter(Boolean).map(parseFloat)
const alpha=p.length>3?p[3]:1
if(alpha>=0.5){dark=(0.2126*p[0]+0.7152*p[1]+0.0722*p[2])/ 255<0.45
break}}
if(cs.backgroundImage&&cs.backgroundImage.indexOf('url(')!==-1){dark=true
break}}
header.classList.toggle('is-on-dark',dark)}
if(!isHeaderScrollBound){let ticking=false
window.addEventListener('scroll',()=>{if(!ticking){ticking=true
requestAnimationFrame(()=>{const header=document.getElementById('header')
if(header&&!header.classList.contains('header-dashboard')){header.classList.toggle('sticky',window.scrollY>=5)}
updateProgress(header)
if(window.scrollY<5)detectTone(header)
ticking=false})}},{passive:true})
window.addEventListener('resize',()=>detectTone(document.getElementById('header')),{passive:true})
window.addEventListener('load',()=>detectTone(document.getElementById('header')))
window.addEventListener('lavdin:pageLoaded',()=>{const header=document.getElementById('header')
updateProgress(header)
detectTone(header)})
isHeaderScrollBound=true}
const header=document.getElementById('header')
if(header&&!header.classList.contains('header-dashboard')){header.classList.toggle('sticky',window.scrollY>=5)}
updateProgress(header)
detectTone(header)
if(/Mac|iPhone|iPad/i.test(navigator.platform||navigator.userAgent||'')){document.querySelectorAll('[data-lv-kbd]').forEach(k=>{k.textContent='⌘K'})}},checkAuthRedirect:()=>{if(new URLSearchParams(window.location.search).has('auth_redirect')){if(typeof window.openModal==='function')
window.openModal('authInfoModal')}}}})()
window.openModal=function(modalId){const el=document.getElementById(modalId)
if(!el)return
el.classList.add('active')
if(el.classList.contains('custom-modal')||el.classList.contains('search-engine-overlay')){el.style.display='flex'}
document.body.classList.add('modal-open')
document.documentElement.style.overflow='hidden'
if(el.classList.contains('modal')&&window.bootstrap?.Modal){try{const bsModal=window.bootstrap.Modal.getOrCreateInstance(el)
if(bsModal)bsModal.show()}catch(e){console.warn('LAVDIN: Failed to show modal via JS',e)}}}
window.cleanupModalState=function(){const hasOpenModals=!!document.querySelector('.modal.active, .modal.show, .custom-modal.active, .search-engine-overlay.active, .review-modal.active, .pm-lightbox.active')
const hasOpenSidebar=!!document.querySelector('.dashboard-sidebar-show, .nav-open, .show-menu')
if(!hasOpenModals&&!hasOpenSidebar){document.body.classList.remove('modal-open')
document.body.style.overflow=''
document.body.style.paddingRight=''
document.documentElement.style.overflow=''
document.documentElement.style.overflowX='hidden'
document.querySelectorAll('.modal-backdrop').forEach(bg=>bg.remove())}}
window.closeModal=function(target){const el=typeof target==='string'?document.getElementById(target):target
if(!el)return
const isBsModal=el.classList.contains('modal')
el.classList.remove('active')
if(isBsModal&&window.bootstrap?.Modal){try{const bsModal=window.bootstrap.Modal.getInstance(el)||window.bootstrap.Modal.getOrCreateInstance(el)
if(bsModal)bsModal.hide()}catch(e){console.warn('LAVDIN: Failed to hide modal via JS',e)}}else{el.classList.remove('show')}
if(el.classList.contains('custom-modal')||el.classList.contains('search-engine-overlay')||el.classList.contains('review-modal')){el.style.opacity='0'
setTimeout(()=>{if(!el.classList.contains('active')){el.style.display='none'
el.style.opacity=''}},300)}
setTimeout(window.cleanupModalState,400)}
document.addEventListener('hidden.bs.modal',function(e){if(e.target){e.target.classList.remove('active')}
window.cleanupModalState()})
window.initHelpTriggers=function(){document.querySelectorAll('.help-trigger').forEach(el=>{if(!el.dataset.helpBound){el.addEventListener('click',e=>{e.preventDefault()
const targetId=el.getAttribute('data-bs-target')?.replace('#','')||'manualHelpModal'
if(typeof window.openModal==='function'){window.openModal(targetId)}else if(window.bootstrap?.Modal){const targetEl=document.getElementById(targetId)
if(targetEl){try{window.bootstrap.Modal.getOrCreateInstance(targetEl).show()}catch(e){console.warn('LAVDIN: Failed to show modal via JS',e)}}}})
el.dataset.helpBound='true'}})}
const runUiInit=()=>{initLavdinConfig()
window.LavdinUI.initHeader()
window.LavdinUI.initReveals()
window.initHelpTriggers()
window.LavdinUI.checkAuthRedirect()
document.querySelectorAll('.toggle-password-btn').forEach(btn=>{const input=(btn.closest('.position-relative')||btn.parentElement).querySelector('input');if(input)input.classList.add('has-toggle');});document.querySelectorAll('input[type="password"]:not(.has-toggle)').forEach(input=>{if(input.classList.contains('no-toggle'))return;input.classList.add('has-toggle');const wrapper=document.createElement('div');wrapper.className='position-relative toggle-wrapper w-100';input.parentNode.insertBefore(wrapper,input);wrapper.appendChild(input);const btn=document.createElement('button');btn.type='button';btn.className='btn btn-link position-absolute end-0 top-50 translate-middle-y text-muted text-decoration-none shadow-none toggle-password-btn px-3';btn.style.zIndex='5';btn.innerHTML='<i class="fas fa-eye-slash"></i>';wrapper.appendChild(btn);});}
if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',runUiInit)}else{runUiInit()}
window.addEventListener('lavdin:pageLoaded',runUiInit)
document.addEventListener('change',function(e){if(e.target&&e.target.classList&&e.target.classList.contains('auto-submit-input')){if(e.target.form){e.target.form.submit()}}})
document.addEventListener('click',function(e){if(e.target&&e.target.closest){const btn=e.target.closest('.btn-remove-parent-row')
if(btn){const row=btn.closest('.package-service-row')
if(row)row.remove()}
const toggleBtn=e.target.closest('.toggle-password-btn')
if(toggleBtn){e.preventDefault()
const input=(toggleBtn.closest('.position-relative')||toggleBtn.parentElement).querySelector('input')
if(input){const isPass=input.type==='password'
input.type=isPass?'text':'password'
const icon=toggleBtn.querySelector('i')
if(icon){icon.classList.toggle('fa-eye',!isPass)
icon.classList.toggle('fa-eye-slash',isPass)}}}}});(function(){"use strict";let activeSkeletonInjectionId=0;window.LavdinSkeletons={renderkatalogSkeleton:function(arg1,arg2,container,arg4){if(!container)return;const currentId=++activeSkeletonInjectionId;requestAnimationFrame(()=>{if(currentId!==activeSkeletonInjectionId)return;const skeletonHTML=`
                <div class="page-body" style="opacity: 1; transition: opacity 0.3s ease; width: 100%;">
                    <div class="container-fluid dashboard-page-container" style="max-width: 1400px; padding-top: 1.5rem;">
                        <!-- Hero Banner Skeleton -->
                        <div class="ent-skeleton mb-4 mt-2" style="border-radius: 24px; height: 220px; width: 100%;"></div>

                        <div class="row g-4">
                            <!-- Sidebar Skeleton -->
                            <div class="col-lg-3 d-none d-lg-block">
                                <div class="ent-skeleton" style="height: 550px; border-radius: 16px; width: 100%;"></div>
                            </div>
                            
                            <!-- Main Content Skeleton -->
                            <div class="col-lg-9 col-12">
                                <!-- Categories Scroller Skeleton -->
                                <div class="d-flex gap-2 mb-4 pb-2 overflow-hidden">
                                    <div class="ent-skeleton" style="height: 42px; width: 80px; border-radius: 30px; flex-shrink: 0;"></div>
                                    <div class="ent-skeleton" style="height: 42px; width: 120px; border-radius: 30px; flex-shrink: 0;"></div>
                                    <div class="ent-skeleton" style="height: 42px; width: 150px; border-radius: 30px; flex-shrink: 0;"></div>
                                    <div class="ent-skeleton" style="height: 42px; width: 90px; border-radius: 30px; flex-shrink: 0;"></div>
                                </div>

                                <!-- Title Skeleton -->
                                <div class="d-flex align-items-center justify-content-between mb-4">
                                    <div class="ent-skeleton" style="height: 32px; width: 250px; border-radius: 8px;"></div>
                                </div>

                                <!-- Cards Grid Skeleton -->
                                <div class="row g-4 justify-content-center">
                                    ${Array.from({length: 8}).map(() => `
                                        <div class="col-sm-6 col-lg-4 col-xl-3">
                                            <div class="ent-skeleton" style="height: 380px; border-radius: 16px; width: 100%;"></div>
                                        </div>
                                    `).join('')}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>`;container.innerHTML=skeletonHTML;});},renderBookingSkeleton:function(container){if(!container)return;const currentId=++activeSkeletonInjectionId;requestAnimationFrame(()=>{if(currentId!==activeSkeletonInjectionId)return;const skeletonHTML=`
                <div class="booking-wrapper container-fluid py-5" style="opacity: 1; transition: opacity 0.3s ease; width: 100%;">
                    <div class="row g-4 g-lg-5">
                        <div class="col-lg-8">
                            <div class="booking-wizard-box p-3 p-md-5" style="background: var(--color-bg-card, #fff); border-radius: 20px; border: 1px solid var(--booking-border, rgba(0,0,0,0.1));">
                                <!-- Header -->
                                <div class="ent-skeleton" style="height: 40px; width: 350px; margin-bottom: 12px; border-radius: 8px;"></div>
                                <div class="ent-skeleton" style="height: 20px; width: 250px; margin-bottom: 40px; border-radius: 8px;"></div>
                                
                                <!-- Stepper -->
                                <div class="ent-skeleton" style="height: 60px; width: 100%; margin-bottom: 50px; border-radius: 30px;"></div>
                                
                                <!-- Content Area: Title -->
                                <div class="ent-skeleton" style="height: 24px; width: 250px; margin: 0 auto 30px auto; border-radius: 8px;"></div>
                                
                                <!-- Search bar -->
                                <div class="ent-skeleton" style="height: 48px; width: 100%; margin-bottom: 30px; border-radius: 8px;"></div>

                                <!-- Cards Grid -->
                                <div class="row g-4">
                                    <div class="col-md-6"><div class="ent-skeleton" style="height: 120px; width: 100%; border-radius: 12px;"></div></div>
                                    <div class="col-md-6"><div class="ent-skeleton" style="height: 120px; width: 100%; border-radius: 12px;"></div></div>
                                    <div class="col-md-6"><div class="ent-skeleton" style="height: 120px; width: 100%; border-radius: 12px;"></div></div>
                                    <div class="col-md-6"><div class="ent-skeleton" style="height: 120px; width: 100%; border-radius: 12px;"></div></div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-4 d-none d-lg-block">
                            <div class="booking-summary-sidebar sticky-top" style="top: 100px;">
                                <div class="summary-card" style="background: var(--color-bg-card, #fff); border-radius: 20px; border: 1px solid var(--booking-border, rgba(0,0,0,0.1)); padding: 30px;">
                                    <div class="ent-skeleton" style="height: 28px; width: 60%; margin-bottom: 30px; border-radius: 8px;"></div>
                                    <div class="ent-skeleton" style="height: 65px; width: 100%; margin-bottom: 15px; border-radius: 12px;"></div>
                                    <div class="ent-skeleton" style="height: 65px; width: 100%; margin-bottom: 15px; border-radius: 12px;"></div>
                                    <div class="ent-skeleton" style="height: 65px; width: 100%; margin-bottom: 15px; border-radius: 12px;"></div>
                                    <div class="ent-skeleton" style="height: 65px; width: 100%; margin-bottom: 15px; border-radius: 12px;"></div>
                                    <div class="ent-skeleton mt-4" style="height: 35px; width: 100%; border-radius: 8px; border-top: 1px solid var(--color-border-main, rgba(0,0,0,0.1)); padding-top: 15px; box-sizing: content-box;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>`;container.innerHTML=skeletonHTML;});}};})();;class GraphicsManager{static STORAGE_KEY="lavdin-graphics";static init(){const currentGraphics=this.getGraphics();this.applyGraphics(currentGraphics);this.bindToggles();}
static getGraphics(){return localStorage.getItem(this.STORAGE_KEY)||"standard";}
static setGraphics(level){if(level!=="low"&&level!=="standard")return;localStorage.setItem(this.STORAGE_KEY,level);this.applyGraphics(level);this.updateToggles(level);}
static applyGraphics(level){document.documentElement.setAttribute("data-graphics",level);document.documentElement.classList.remove("graphics-low","graphics-standard",);document.documentElement.classList.add(`graphics-${level}`);window.dispatchEvent(new CustomEvent("lavdin:graphics-changed",{detail:{level}}),);}
static bindToggles(){const toggles=document.querySelectorAll(".js-graphics-toggle");toggles.forEach((toggle)=>{if(toggle.type==="checkbox"){toggle.checked=this.getGraphics()==="standard";}else{toggle.value=this.getGraphics();}
if(!toggle.dataset.bound){toggle.addEventListener("change",(e)=>{const newLevel=e.target.checked?"standard":"low";this.setGraphics(newLevel);});toggle.dataset.bound="true";}});const selects=document.querySelectorAll(".js-graphics-select");selects.forEach((select)=>{select.value=this.getGraphics();if(!select.dataset.bound){select.addEventListener("change",(e)=>{this.setGraphics(e.target.value);});select.dataset.bound="true";}});}
static updateToggles(level){const toggles=document.querySelectorAll(".js-graphics-toggle");toggles.forEach((toggle)=>{if(toggle.type==="checkbox"){toggle.checked=level==="standard";}});const selects=document.querySelectorAll(".js-graphics-select");selects.forEach((select)=>{select.value=level;});}}
function initGraphicsManager(){GraphicsManager.init();}
if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",initGraphicsManager);}else{initGraphicsManager();}
window.addEventListener("lavdin:pageLoaded",initGraphicsManager);;const LavdinAuth={handleClientLogin:async(event)=>{event.preventDefault();const formEl=event.target;const submitBtn=formEl.querySelector('button[type="submit"]');const errorBox=formEl.querySelector(".client-login-error");const formData=new FormData(formEl);if(submitBtn){submitBtn.disabled=true;submitBtn.dataset.oldText=submitBtn.innerHTML;submitBtn.innerHTML='<i class="fas fa-spinner fa-spin me-2"></i> Čakajte...';}
if(errorBox){errorBox.style.display="none";}
try{const response=await fetch("/api/auth/login",{method:"POST",body:formData});const contentType=response.headers.get("content-type");if(!contentType||!contentType.includes("application/json")){const rawText=await response.text();if(rawText.toLowerCase().includes("csrf")||response.status===403){throw new Error("CSRF_EXPIRED");}
throw new Error("Server returned non-JSON response.");}
const result=await response.json();if(result.success){const requiresPgp=result.data?.pgp_required||result.pgp_required;if(requiresPgp){const challenge=result.data?.challenge||result.challenge;LavdinAuth.renderPgpChallenge(formEl,challenge);return;}
const requiresChallenge=result.data?.login_challenge||result.login_challenge;if(requiresChallenge){const challengeToken=result.data?.challenge_token||result.challenge_token;LavdinAuth.renderDeviceChallenge(formEl,challengeToken);return;}
let redirectUrl=result.data?.redirect||result.redirect||"/app/client/user/";const isCoreDomain=/^(www\.|panel\.|forum\.|chat\.)?lavdin\.(sk|com|cz)$/.test(window.location.hostname)||window.location.hostname==="localhost";if(!isCoreDomain){redirectUrl=window.location.href;}
if(window.LavdinLoader&&typeof window.LavdinLoader.show==="function"){window.LavdinLoader.show("Pripravujem prostredie...");setTimeout(()=>{window.location.href=redirectUrl;},600);}else{window.location.href=redirectUrl;}}else{const isUnverified=result.data?.unverified;if(isUnverified&&result.data?.redirect){if(errorBox){errorBox.innerHTML=`${result.error || "Váš e-mail nie je overený."} <br><span class="small font-normal">Presmerovávam na overenie...</span>`;errorBox.style.display="block";}
setTimeout(()=>{window.location.href=result.data.redirect;},1500);return;}
if(errorBox){errorBox.textContent=result.error||"Chyba pri prihlásení.";errorBox.style.display="block";}
if(submitBtn){submitBtn.disabled=false;submitBtn.innerHTML=submitBtn.dataset.oldText||"Prihlásiť sa";}}}catch(error){console.error("Login error:",error);if(errorBox){if(error.message==="CSRF_EXPIRED"||error.message.includes("CSRF")){errorBox.textContent="Relácia vypršala. Prosím, obnovte stránku (F5).";}else{errorBox.textContent="Chyba spojenia so serverom.";}
errorBox.style.display="block";}
if(submitBtn){submitBtn.disabled=false;submitBtn.innerHTML=submitBtn.dataset.oldText||"Prihlásiť sa";}}},renderDeviceChallenge:(formEl,challengeToken)=>{formEl.innerHTML=`
        <div class="alert alert-info border-0 small mb-4 rounded-1">
            <i class="fas fa-shield-alt me-2"></i> Zaznamenali sme nové zariadenie. Skontrolujte si email.
        </div>
        <div class="mb-4">
            <label class="form-label fw-bold small text-muted">Overovací kód (6 číslic)</label>
            <input type="text" id="deviceChallengeCode" class="form-control px-3 py-3 font-monospace text-center fs-3 letter-spacing-5" maxlength="6" placeholder="000000" required autocomplete="off">
        </div>
        <button type="button" id="verifyDeviceBtn" class="btn btn-lavdin-primary w-100 py-3 fw-bold">
            Overiť a pokračovať <i class="fas fa-arrow-right ms-2 opacity-75"></i>
        </button>
    `;const codeInput=document.getElementById('deviceChallengeCode');codeInput.focus();if(LavdinAuth.pollingInterval)clearInterval(LavdinAuth.pollingInterval);LavdinAuth.pollingInterval=setInterval(async()=>{try{const pData=new FormData();pData.append('token',challengeToken);if((document.querySelector('meta[name="csrf-token"]')?.content||'')){pData.append('csrf_token',(document.querySelector('meta[name="csrf-token"]')?.content||''));}
const res=await fetch('/api/security/device-status',{method:'POST',body:pData});const data=await res.json();if(data.success&&data.status==='approved'){clearInterval(LavdinAuth.pollingInterval);if(data.pgp_required){const modalEl=document.getElementById('loginConfirmationModal');if(modalEl){const modal=bootstrap?.Modal?.getInstance(modalEl);if(modal){modal.hide();}}
LavdinAuth.renderPgpChallenge(formEl,data.challenge);}else{window.location.href=data.redirect||'/';}}else if(data.rejected||data.timeout){clearInterval(LavdinAuth.pollingInterval);alert(data.error||'Prihlásenie zrušené.');window.location.reload();}}catch(e){}},3000);const verifyBtn=document.getElementById('verifyDeviceBtn');verifyBtn.addEventListener('click',async function(){const code=codeInput.value.trim();if(code.length!==6){alert('Prosím, zadajte 6-miestny kód.');return;}
verifyBtn.disabled=true;verifyBtn.innerHTML='<i class="fas fa-spinner fa-spin me-2"></i> Overujem...';const pData=new FormData();pData.append('token',challengeToken);pData.append('code',code);if((document.querySelector('meta[name="csrf-token"]')?.content||'')){pData.append('csrf_token',(document.querySelector('meta[name="csrf-token"]')?.content||''));}
try{const res=await fetch('/api/auth/verify-login-code',{method:'POST',body:pData});const data=await res.json();if(data.success){if(data.data?.pgp_required||data.pgp_required){const modalEl=document.getElementById('loginConfirmationModal');if(modalEl){const modal=bootstrap.Modal.getInstance(modalEl);if(modal){modal.hide();}}
LavdinAuth.renderPgpChallenge(formEl,data.data?.challenge||data.challenge);}else{window.location.href=data.data?.redirect||data.redirect||'/';}}else{alert(data.error||'Neplatný kód.');verifyBtn.disabled=false;verifyBtn.innerHTML='Overiť a pokračovať <i class="fas fa-arrow-right ms-2 opacity-75"></i>';}}catch(err){alert('Chyba spojenia pri overovaní kódu.');verifyBtn.disabled=false;verifyBtn.innerHTML='Overiť a pokračovať <i class="fas fa-arrow-right ms-2 opacity-75"></i>';}});},renderPgpChallenge:(formEl,challengeString)=>{formEl.innerHTML=`
        <div class="alert alert-warning border-0 small mb-4 rounded-1">
            <i class="fas fa-lock me-2"></i> PGP Dvojfaktorové overenie pre administrátora
        </div>
        <div class="mb-3">
            <label class="form-label fw-bold small text-muted">Výzva (Challenge)</label>
            <textarea id="pgpChallengeBox" class="form-control  font-monospace small" rows="3" readonly></textarea>
        </div>
        <div class="mb-4">
            <label class="form-label fw-bold small text-muted">Váš PGP Podpis</label>
            <textarea id="pgpSignatureInput" class="form-control font-monospace small" rows="5" placeholder="-----BEGIN PGP SIGNED MESSAGE-----..." required></textarea>
        </div>
        <button type="button" id="verifyPgpBtn" class="btn btn-lavdin-primary w-100 py-3 fw-bold">
            Overiť podpis <i class="fas fa-key ms-2 opacity-75"></i>
        </button>
    `;document.getElementById("pgpChallengeBox").textContent=challengeString;const verifyBtn=document.getElementById('verifyPgpBtn');verifyBtn.addEventListener('click',async function(){const sigInput=document.getElementById('pgpSignatureInput').value.trim();if(!sigInput){alert('Prosím, zadajte PGP podpis.');return;}
verifyBtn.disabled=true;verifyBtn.innerHTML='<i class="fas fa-spinner fa-spin me-2"></i> Overujem...';const pData=new FormData();pData.append('signature',sigInput);try{const res=await fetch('/api/auth/verify-pgp-login',{method:'POST',body:pData});const data=await res.json();if(data.success){window.location.href=data.data?.redirect||data.redirect||'/superadmin/';}else{alert(data.error||'Neplatný podpis.');verifyBtn.disabled=false;verifyBtn.innerHTML='Overiť podpis <i class="fas fa-key ms-2 opacity-75"></i>';}}catch(err){alert('Chyba spojenia pri overovaní podpisu.');verifyBtn.disabled=false;verifyBtn.innerHTML='Overiť podpis <i class="fas fa-key ms-2 opacity-75"></i>';}});},clearPollingInterval:()=>{if(LavdinAuth.pollingInterval){clearInterval(LavdinAuth.pollingInterval);LavdinAuth.pollingInterval=null;}}};window.LavdinAuth=LavdinAuth;;(function(){"use strict";const AJAX_HEADER="X-Lavdin-Ajax";const MAIN_SELECTOR="main";const LOADER_SELECTOR="#lavdin-booter";const IGNORED_EXTENSIONS=/\.(pdf|jpg|png|zip|doc|docx)$/i;window.Lavdin=window.Lavdin||{};window.Lavdin.cleanupRegistry=new Set();window.Lavdin.registerCleanup=function(fn){if(typeof fn==="function"){window.Lavdin.cleanupRegistry.add(fn);}};let activeRequest=null;let loaderTimeout=null;async function executeScripts(container,newNonce){const scriptWithNonce=document.querySelector("script[nonce]");const globalNonce=window.LAVDIN_NONCE||(scriptWithNonce?scriptWithNonce.nonce:"")||(typeof APP_NONCE!=="undefined"?APP_NONCE:"");const scripts=Array.from(container.querySelectorAll("lavdin-script, script"),);const promises=[];const inlineScripts=[];scripts.forEach((oldScript)=>{const src=oldScript.getAttribute("src");if(!src){inlineScripts.push(oldScript);return;}
const urlObj=new URL(src,window.location.origin);const basePath=urlObj.pathname;const coreList=(window.LAVDIN&&window.LAVDIN.bundled_scripts)?window.LAVDIN.bundled_scripts:["bootstrap","unified","lavdin_csrf","lavdin_ui_core","lavdin_theme","lavdin_auth","lavdin_social","lavdin_reviews","lavdin_transitions","lavdin_global_events","jquery","lavdin_ajax","lavdin_skeletons","lavdin_chat_engine","lavdin_chat_notifications","lavdin_analytics","layout_init","admin_sessions","lavdin_login_confirmation","security_alerts","admin_chat"];const isCore=coreList.some((core)=>{const scriptName=basePath.split('/').pop().toLowerCase();return scriptName===`${core.toLowerCase()}.js`||scriptName===`${core.toLowerCase()}.min.js`;});if(!window._lavdinLoadedScripts){window._lavdinLoadedScripts=new Set();document.querySelectorAll("script[src]").forEach((s)=>{if(s.src){try{const sUrl=new URL(s.src,window.location.origin);window._lavdinLoadedScripts.add(sUrl.pathname);}catch(e){}}});}
const allLoaded=document.querySelectorAll(`script[src*="${basePath}"]`);const isAlreadyActive=window._lavdinLoadedScripts.has(basePath)||Array.from(allLoaded).some((s)=>s!==oldScript);if(isCore||isAlreadyActive){if(oldScript.parentNode)oldScript.parentNode.removeChild(oldScript);return;}
window._lavdinLoadedScripts.add(basePath);const newScript=document.createElement("script");Array.from(oldScript.attributes).forEach((attr)=>{if(attr.name.toLowerCase()!=="nonce"){newScript.setAttribute(attr.name,attr.value);}});if(globalNonce){const scriptNonce=oldScript.getAttribute("data-nonce")||oldScript.nonce||oldScript.getAttribute("nonce");if(newNonce&&scriptNonce!==newNonce){console.warn("[AJAX] Blocked script due to nonce mismatch (XSS attempt?)",oldScript,);return;}
newScript.nonce=globalNonce;newScript.setAttribute("nonce",globalNonce);}
newScript.src=src;newScript.async=false;promises.push(new Promise((resolve)=>{newScript.onload=resolve;newScript.onerror=resolve;}),);document.head.appendChild(newScript);if(oldScript.parentNode)oldScript.parentNode.removeChild(oldScript);});await Promise.all(promises);inlineScripts.forEach((oldScript)=>{const newScript=document.createElement("script");Array.from(oldScript.attributes).forEach((attr)=>{if(attr.name.toLowerCase()!=="nonce"){newScript.setAttribute(attr.name,attr.value);}});if(globalNonce){const scriptNonce=oldScript.getAttribute("data-nonce")||oldScript.nonce||oldScript.getAttribute("nonce");if(newNonce&&scriptNonce!==newNonce){console.warn("[AJAX] Blocked inline script due to nonce mismatch",oldScript,);return;}
newScript.nonce=globalNonce;newScript.setAttribute("nonce",globalNonce);}
const inlineCode=oldScript.textContent||oldScript.innerHTML;newScript.textContent=inlineCode;if(oldScript.parentNode){oldScript.parentNode.replaceChild(newScript,oldScript);}else{container.appendChild(newScript);}});return true;}
async function manageHeadElements(tempDiv,url){const bodyClassesContainer=tempDiv.querySelector("#ajax-body-classes");const headerClassesMarker=tempDiv.querySelector("#ajax-header-classes");const mainSyncMarker=tempDiv.querySelector("#ajax-main-sync");const oldInjected=Array.from(document.querySelectorAll("[data-ajax-injected]"),);const newElements=Array.from(tempDiv.querySelectorAll("link, style, script[src]"),);const toKeep=[];const promises=[];const existingStylesMap=new Map();document.querySelectorAll("style").forEach((style)=>{existingStylesMap.set(style.textContent.trim(),style);});newElements.forEach((el)=>{if(el.tagName==="SCRIPT"){const src=el.getAttribute("src");if(src){if(!window._lavdinLoadedScripts){window._lavdinLoadedScripts=new Set();document.querySelectorAll("script[src]").forEach((s)=>{if(s.src){try{const sUrl=new URL(s.src,window.location.origin);window._lavdinLoadedScripts.add(sUrl.pathname);}catch(e){}}});}
const urlObj=new URL(src,window.location.origin);const basePath=urlObj.pathname;if(basePath.includes("bundle_")){const filenameMatch=basePath.match(/(bundle_[a-z_]+_)[a-f0-9]{32}_/,);if(filenameMatch){const bundlePrefix=filenameMatch[1];const currentBundle=document.querySelector(`script[src*='${bundlePrefix}']`,);const currentBundlePath=currentBundle?new URL(currentBundle.src,window.location.origin).pathname:"";if(currentBundlePath===basePath)return;if(currentBundle){console.warn("[AJAX] Bundle hash changed ("+
bundlePrefix+"). Forcing full reload.",);throw new Error("ForceReloadBundleChanged");}}}else{const coreList=(window.LAVDIN&&window.LAVDIN.bundled_scripts)?window.LAVDIN.bundled_scripts:["bootstrap","unified","lavdin_csrf","lavdin_ui_core","lavdin_theme","lavdin_auth","lavdin_social","lavdin_reviews","lavdin_transitions","lavdin_global_events","jquery","lavdin_ajax","lavdin_skeletons","lavdin_chat_engine","lavdin_chat_notifications","lavdin_analytics","layout_init","admin_sessions","lavdin_login_confirmation","security_alerts","admin_chat"];const isCore=coreList.some((core)=>{const scriptName=basePath.split('/').pop().toLowerCase();return scriptName===`${core.toLowerCase()}.js`||scriptName===`${core.toLowerCase()}.min.js`;});if(isCore)return;}
if(!window._lavdinLoadedScripts.has(basePath)){window._lavdinLoadedScripts.add(basePath);const newScript=document.createElement("script");Array.from(el.attributes).forEach((attr)=>{if(attr.name!=="nonce")
newScript.setAttribute(attr.name,attr.value);});const scriptWithNonce=document.querySelector("script[nonce]");const globalNonce=window.LAVDIN_NONCE||(scriptWithNonce?scriptWithNonce.nonce:"")||(typeof APP_NONCE!=="undefined"?APP_NONCE:"");if(globalNonce){newScript.nonce=globalNonce;newScript.setAttribute("nonce",globalNonce);}
newScript.async=false;newScript.setAttribute("data-ajax-injected","true");document.head.appendChild(newScript);promises.push(new Promise((resolve)=>{newScript.onload=resolve;newScript.onerror=resolve;}),);}}
return;}
if(el.tagName==="LINK"&&el.getAttribute("href")){const href=el.getAttribute("href");const rel=el.getAttribute("rel")||"";const existing=document.querySelector(`link[href="${href}"][rel="${rel}"]`,);if(existing){if(existing.hasAttribute("data-ajax-injected"))
toKeep.push(existing);return;}}
if(el.tagName==="STYLE"){const newContent=el.textContent.trim();const existing=existingStylesMap.get(newContent);if(existing){if(existing.hasAttribute("data-ajax-injected"))
toKeep.push(existing);return;}
existingStylesMap.set(newContent,el);}
el.setAttribute("data-ajax-injected","true");document.head.appendChild(el);if(el.tagName==="LINK"&&el.rel==="stylesheet"){promises.push(new Promise((resolve)=>{el.onload=()=>{if(el.media==="print")el.media="all";resolve();};el.onerror=()=>{if(el.media==="print")el.media="all";resolve();};}),);}});await Promise.all(promises);if(bodyClassesContainer){const newClasses=bodyClassesContainer.getAttribute("data-classes").split(" ").filter((c)=>c.trim());const currentClasses=Array.from(document.body.classList);const protectedClasses=["js-enabled","modal-open","system-booting","sidebar-collapsed","connection-established","session-secured","dark-theme","light-theme"];currentClasses.forEach((cls)=>{if(!newClasses.includes(cls)&&!protectedClasses.includes(cls)){document.body.classList.remove(cls);}});newClasses.forEach((cls)=>{if(!protectedClasses.includes(cls)){document.body.classList.add(cls);}});bodyClassesContainer.remove();}
const headerElement=document.getElementById("header");const navbarSyncMarker=tempDiv.querySelector("#ajax-navbar-sync");const newHeader=navbarSyncMarker?navbarSyncMarker.querySelector("#header"):null;if(headerElement&&newHeader){const badges=[".unread-count-badge",".res-unread-count-badge",".support-unread-badge",".global-notifications-badge",];const badgeData=[];badges.forEach((selector)=>{const oldBadge=headerElement.querySelector(selector);if(oldBadge){badgeData.push({selector,text:oldBadge.textContent,display:oldBadge.style.display,});}});headerElement.innerHTML=newHeader.innerHTML;headerElement.className=newHeader.className;badgeData.forEach((data)=>{const newBadge=headerElement.querySelector(data.selector);if(newBadge){newBadge.textContent=data.text;newBadge.style.display=data.display;}});}else if(headerElement&&headerClassesMarker){const newHeaderClasses=headerClassesMarker.getAttribute("data-classes").split(" ").filter((c)=>c.trim());const currentHeaderClasses=Array.from(headerElement.classList);currentHeaderClasses.forEach((cls)=>{if(!newHeaderClasses.includes(cls)){headerElement.classList.remove(cls);}});newHeaderClasses.forEach((cls)=>headerElement.classList.add(cls));}
if(headerClassesMarker)headerClassesMarker.remove();if(navbarSyncMarker)navbarSyncMarker.remove();const newGlobalConfig=tempDiv.querySelector('#lavdinGlobalConfig');const oldGlobalConfig=document.getElementById('lavdinGlobalConfig');if(newGlobalConfig&&oldGlobalConfig){Array.from(newGlobalConfig.attributes).forEach(attr=>{oldGlobalConfig.setAttribute(attr.name,attr.value);});oldGlobalConfig.textContent=newGlobalConfig.textContent;}
const mainContent=document.querySelector(MAIN_SELECTOR);if(mainSyncMarker&&mainContent){let newClasses=(mainSyncMarker.getAttribute("data-classes")||"").split(" ").filter((c)=>c.trim());const newStyles=mainSyncMarker.getAttribute("data-styles")||"";const animClasses=["dash-fade-in","animate-fade-in","animate-fade-up","fade-in-up",];if(url.includes("/katalog")||url.includes("/booking")){newClasses=newClasses.filter((c)=>c!=="main-content-default");if(!newClasses.includes("main-content"))
newClasses.push("main-content");}
const currentMainClasses=Array.from(mainContent.classList);currentMainClasses.forEach((cls)=>{if(!newClasses.includes(cls)&&!animClasses.includes(cls)){mainContent.classList.remove(cls);}});newClasses.forEach((cls)=>{if(cls&&!animClasses.includes(cls))mainContent.classList.add(cls);});const currentOpacity=mainContent.style.opacity;const currentAnimation=mainContent.style.animation;const currentTransform=mainContent.style.transform;mainContent.setAttribute("style",newStyles);mainContent.style.transition="none";if(currentOpacity!=="")mainContent.style.opacity=currentOpacity;if(currentAnimation!=="")
mainContent.style.animation=currentAnimation;if(currentTransform!=="")
mainContent.style.transform=currentTransform;mainSyncMarker.remove();}
oldInjected.forEach((el)=>{if(!toKeep.includes(el))el.remove();});}
function updateActiveLinks(url){try{const urlObj=new URL(url,window.location.origin);const fullPath=urlObj.pathname+urlObj.search;document.querySelectorAll("#sidebar .nav-link, #sidebar .dashboard-sidebar-brand",).forEach((link)=>{const linkUrl=new URL(link.href,window.location.origin);const linkFullPath=linkUrl.pathname+linkUrl.search;if(fullPath===linkFullPath){link.classList.add("active");const accordion=link.closest(".sidebar-accordion");if(accordion)accordion.classList.add("active");}else{link.classList.remove("active");}});}catch(e){console.warn("Sidebar sync failed",e);}}
function getSkeletonType(urlObj){const path=urlObj.pathname;if(path==="/katalog"||path==="/katalog/"||path.startsWith("/katalog?"))
return"katalog";if(path.includes("/booking")||urlObj.hostname.startsWith("booking."))
return"booking";return null;}
function showSkeleton(mainContent,skeletonType){if(!mainContent||typeof window.LavdinSkeletons==="undefined")
return false;window.scrollTo({top:0,behavior:"auto"});document.documentElement.scrollTop=0;document.body.scrollTop=0;document.querySelectorAll(".main-content, .main-content-no-padding-top, .chat-page-main, .dashboard-main, .tenant-page",).forEach((el)=>(el.scrollTop=0));document.body.classList.remove("is-landing-page");mainContent.innerHTML="";mainContent.style.transition="none";mainContent.style.opacity="1";mainContent.style.transform="none";try{if(skeletonType==="katalog"){window.LavdinSkeletons.renderkatalogSkeleton(null,null,mainContent,null,);}else if(skeletonType==="booking"){window.LavdinSkeletons.renderBookingSkeleton(mainContent);}}catch(e){console.error("[AJAX] Error rendering skeleton:",e);}
mainContent.style.animation="none";void mainContent.offsetHeight;mainContent.style.animation="fadeSlideUp 0.3s cubic-bezier(0.25, 1, 0.5, 1) forwards";return true;}
function fadeOutContent(mainContent){if(!mainContent)return;if(mainContent._lavdinCleanup){mainContent.removeEventListener("animationend",mainContent._lavdinCleanup,);mainContent._lavdinCleanup=null;}
mainContent.style.transition="opacity 0.2s cubic-bezier(0.4, 0, 0.2, 1), transform 0.2s cubic-bezier(0.4, 0, 0.2, 1)";mainContent.style.animation="none";void mainContent.offsetHeight;mainContent.style.opacity="0";mainContent.style.transform="translateY(4px)";}
function fadeInContent(mainContent,skipAnimation){if(!mainContent)return;const animClasses=["dash-fade-in","animate-fade-in","animate-fade-up","fade-in-up",];mainContent.classList.remove(...animClasses);mainContent.style.transition="none";if(mainContent._lavdinCleanup){mainContent.removeEventListener("animationend",mainContent._lavdinCleanup,);mainContent._lavdinCleanup=null;}
if(skipAnimation){mainContent.style.opacity="";mainContent.style.transform="";mainContent.style.animation="";mainContent.style.transition="";return;}
mainContent.style.animation="none";mainContent._lavdinCleanup=function cleanup(e){if(e&&e.target!==mainContent)return;mainContent.removeEventListener("animationend",cleanup);mainContent.style.animation="";mainContent.style.transform="";mainContent.style.opacity="";mainContent.style.transition="";if(mainContent._lavdinCleanup===cleanup)
mainContent._lavdinCleanup=null;};mainContent.addEventListener("animationend",mainContent._lavdinCleanup);void mainContent.offsetHeight;mainContent.style.animation="fadeSlideUp 0.3s cubic-bezier(0.25, 1, 0.5, 1) forwards";}
async function loadPage(url,pushState=true){if(activeRequest)activeRequest.abort();if(loaderTimeout){clearTimeout(loaderTimeout);loaderTimeout=null;}
const targetUrlObj=new URL(url,window.location.origin);const loader=document.querySelector(LOADER_SELECTOR);let mainContent=document.querySelector(MAIN_SELECTOR);const skeletonType=getSkeletonType(targetUrlObj);let skeletonShown=false;window.dispatchEvent(new CustomEvent("lavdin:pageLoading",{detail:{url:targetUrlObj.href},}),);if(pushState){history.pushState({url:targetUrlObj.href},"",targetUrlObj.href);window._lastAjaxUrl=targetUrlObj.href;}
document.body.style.overflowAnchor="none";if(mainContent){mainContent.style.minHeight=mainContent.offsetHeight+"px";}
fadeOutContent(mainContent);if(typeof Chart!=="undefined"&&typeof Chart.getChart==="function"){document.querySelectorAll("canvas").forEach((canvas)=>{try{const chart=chart.getChart(canvas);if(chart)chart.destroy();}catch(e){}
canvas.width=0;canvas.height=0;});}
if(skeletonType){loaderTimeout=setTimeout(()=>{skeletonShown=true;showSkeleton(mainContent,skeletonType);},300);}else{loaderTimeout=setTimeout(()=>{if(loader)loader.classList.add("active");},300);}
const controller=new AbortController();activeRequest=controller;let isGracefulReload=false;try{const targetUrl=new URL(url,window.location.origin);if(targetUrl.protocol!==window.location.protocol){console.warn("[AJAX] Protocol mismatch, falling back to full load");window.location.href=url;return;}
let html,responseUrl,responseNonce;const urlStr=targetUrl.toString();if(prefetchMap.has(urlStr)){const cached=prefetchMap.get(urlStr);try{const result=await cached.promise;html=result.html;responseUrl=result.url;responseNonce=result.nonce;prefetchMap.delete(urlStr);}catch(e){prefetchMap.delete(urlStr);}}
if(!html){const fetchPromise=fetch(urlStr,{method:"GET",headers:{[AJAX_HEADER]:"true","Cache-Control":"no-cache, no-store, must-revalidate",Pragma:"no-cache",Expires:"0",},credentials:"include",cache:"no-store",signal:controller.signal,});const response=await fetchPromise;if(activeRequest!==controller)
throw new DOMException("Aborted","AbortError");if(new URL(response.url).origin!==window.location.origin){console.warn("[AJAX] Cross-origin response detected, falling back to full load",);window.location.href=response.url;return;}
if(!response.ok){console.warn(`[AJAX] Server returned ${response.status}, falling back to full load`,);window.location.href=url;return;}
responseNonce=response.headers.get("X-Lavdin-Nonce");html=await response.text();responseUrl=response.url;}
if(activeRequest!==controller)
throw new DOMException("Aborted","AbortError");if(loaderTimeout){clearTimeout(loaderTimeout);loaderTimeout=null;}
if(window.Lavdin&&window.Lavdin.cleanupRegistry){window.Lavdin.cleanupRegistry.forEach((fn)=>{try{fn();}catch(e){console.error("Lavdin Cleanup Error:",e);}});window.Lavdin.cleanupRegistry.clear();}
mainContent=document.querySelector(MAIN_SELECTOR);if(mainContent){updateActiveLinks(url);const settingsTarget=document.getElementById("settings-strip-target");if(settingsTarget)settingsTarget.innerHTML="";const parser=new DOMParser();const tempDiv=parser.parseFromString(html,"text/html");const sidebarSync=tempDiv.querySelector("#ajax-sidebar-sync");const currentSidebar=document.getElementById("sidebar");if(sidebarSync&&currentSidebar){const incomingRole=sidebarSync.getAttribute("data-role");const currentRole=currentSidebar.getAttribute("data-current-role");if(incomingRole&&currentRole&&incomingRole!==currentRole){console.warn("[AJAX] User role changed. Forcing full reload.");throw new Error("ForceReloadRoleChanged");}}
const newTitle=tempDiv.querySelector("title");if(newTitle)document.title=newTitle.textContent;await manageHeadElements(tempDiv,url);if(activeRequest!==controller)
throw new DOMException("Aborted","AbortError");if(window._chatReborn&&typeof window._chatReborn.destroy==="function"){document.body.style.position="";document.body.style.overflow="";document.body.style.height="";document.body.style.width="";document.body.style.inset="";document.documentElement.style.overflow="";document.documentElement.style.position="";document.documentElement.style.height="";document.body.classList.remove("chat-mode-active");window._chatReborn.destroy();window._chatReborn=null;}
const newFragments=tempDiv.querySelector("#lavdin-fragments");const oldFragments=document.getElementById("lavdin-fragments");const newMain=tempDiv.querySelector(MAIN_SELECTOR);const hash=url.includes("#")?url.split("#")[1]:null;const isTabHash=hash&&(hash.startsWith("v-pills-")||hash.includes("tab")||hash==="dash-tabs");const finalUrl=responseUrl||url;window._lastAjaxUrl=finalUrl;const applyDOM=async()=>{const syncNavbar=(id)=>{const newNav=tempDiv.querySelector("#"+id);const oldNav=document.getElementById(id);if(newNav&&oldNav){oldNav.outerHTML=newNav.outerHTML;}else if(newNav&&!oldNav){document.body.appendChild(newNav);}else if(!newNav&&oldNav){oldNav.remove();}};syncNavbar("lavdinToolboxNavbar");syncNavbar("lavdinToolboxNavbarSim");syncNavbar("lavdinMobileBottomNav");const newSidebarSync=tempDiv.querySelector("#ajax-sidebar-sync");const oldSidebar=document.getElementById("sidebar");if(newSidebarSync&&oldSidebar){const incomingSidebar=newSidebarSync.content?newSidebarSync.content.querySelector("#sidebar"):newSidebarSync.querySelector("#sidebar");if(incomingSidebar){oldSidebar.innerHTML=incomingSidebar.innerHTML;oldSidebar.className=incomingSidebar.className;}}
const newFooterSync=tempDiv.querySelector("#ajax-footer-sync");const oldFooter=document.getElementById("kontakt");if(newFooterSync&&oldFooter){const incomingFooter=newFooterSync.content?newFooterSync.content.querySelector("footer"):newFooterSync.querySelector("footer");if(incomingFooter){oldFooter.innerHTML=incomingFooter.innerHTML;oldFooter.className=incomingFooter.className;}}
const newFragments=tempDiv.querySelector("#lavdin-fragments");const oldFragments=document.getElementById("lavdin-fragments");if(newFragments&&oldFragments){oldFragments.innerHTML=newFragments.innerHTML;}
const newLateScripts=tempDiv.querySelector("#lavdin-late-scripts");const oldLateScripts=document.getElementById("lavdin-late-scripts");if(newLateScripts&&oldLateScripts){oldLateScripts.innerHTML=newLateScripts.innerHTML;}
if(typeof bootstrap!=="undefined"){document.querySelectorAll(".modal, .offcanvas").forEach((el)=>{try{const bModal=bootstrap.Modal.getInstance(el);if(bModal){bModal.hide();}
const bOffcanvas=bootstrap.Offcanvas.getInstance(el);if(bOffcanvas){bOffcanvas.hide();}}catch(e){console.warn("[AJAX] Error disposing Bootstrap instance:",e);}});mainContent.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el)=>{const instance=bootstrap.Tooltip.getInstance(el);if(instance)instance.dispose();});mainContent.querySelectorAll('[data-bs-toggle="popover"]').forEach((el)=>{const instance=bootstrap.Popover.getInstance(el);if(instance)instance.dispose();});}
document.querySelectorAll("body > .modal, body > .draft-toast, body > .offcanvas, .modal-backdrop, .offcanvas-backdrop",).forEach((m)=>m.remove());mainContent.innerHTML="";const fragment=document.createDocumentFragment();const nodesToAppend=newMain?newMain.childNodes:tempDiv.body.childNodes;Array.from(nodesToAppend).forEach((node)=>fragment.appendChild(node),);mainContent.appendChild(fragment);if(!hash||isTabHash){window.scrollTo(0,0);document.documentElement.scrollTop=0;document.body.scrollTop=0;document.querySelectorAll(".main-content, .main-content-no-padding-top, .chat-page-main, .dashboard-main, .tenant-page",).forEach((el)=>(el.scrollTop=0));}
fadeInContent(mainContent,skeletonShown);triggerPostDOMScripts();};const triggerPostDOMScripts=async()=>{if(typeof bootstrap!=="undefined"){document.querySelectorAll(".modal-backdrop, .tooltip, .popover").forEach((el)=>el.remove());document.body.classList.remove("modal-open");document.body.style.overflow="";document.body.style.paddingRight="";document.documentElement.style.overflow="";[].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]')).forEach(function(el){new bootstrap.Tooltip(el);});[].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]')).forEach(function(el){new bootstrap.Popover(el);});}
await executeScripts(mainContent,responseNonce);const fragments=document.getElementById("lavdin-fragments");if(fragments)await executeScripts(fragments,responseNonce);const lateScripts=document.getElementById("lavdin-late-scripts");if(lateScripts)await executeScripts(lateScripts,responseNonce);if(window.LavdinUI&&typeof window.LavdinUI.initReveals==="function"){window.LavdinUI.initReveals();}
if(window.LavdinSidebarAccordions&&typeof window.LavdinSidebarAccordions.init==="function"){window.LavdinSidebarAccordions.init();}
window.dispatchEvent(new CustomEvent("lavdin:pageLoaded",{detail:{url:finalUrl}}),);setTimeout(()=>{mainContent.style.minHeight="";},150);if(hash&&!isTabHash){const targetEl=document.getElementById(hash);if(targetEl){setTimeout(()=>{const headerOffset=100;const elementPosition=targetEl.getBoundingClientRect().top;const offsetPosition=elementPosition+window.pageYOffset-headerOffset;window.scrollTo({top:offsetPosition,behavior:"smooth"});},100);}}};await applyDOM();}else{console.error("[AJAX] Target main content not found");window.location.href=url;return;}}catch(error){if(error.name==="AbortError"){if(activeRequest===controller&&mainContent){mainContent.style.transition="opacity 0.2s ease, transform 0.2s ease";mainContent.style.opacity="1";mainContent.style.transform="none";}
return;}
console.error("AJAX Load Error:",error);if(activeRequest===controller&&mainContent){mainContent.style.transition="opacity 0.2s ease";mainContent.style.opacity="1";mainContent.style.transform="none";}
if(error.message==="ForceReloadBundleChanged"){isGracefulReload=true;if(loader)loader.classList.add("active");if(typeof window.showToast==="function"){window.showToast("Aplikácia sa aktualizuje na novú verziu...","info",);}
setTimeout(()=>{window.location.href=url;},500);return;}
if(!navigator.onLine){if(typeof window.showToast==="function"){window.showToast("Ste offline. Skontrolujte pripojenie na internet.","error",);}else{alert("Ste offline. Skontrolujte pripojenie na internet.");}}else{window.location.href=url;}}finally{if(loaderTimeout){clearTimeout(loaderTimeout);loaderTimeout=null;}
if(loader&&!isGracefulReload)loader.classList.remove("active");activeRequest=null;setTimeout(()=>{document.body.style.overflowAnchor="";},350);}}
function shouldHandleLink(link){const url=link.href;if(link.hostname!==window.location.hostname)return false;if(IGNORED_EXTENSIONS.test(url))return false;if(url.startsWith("javascript:"))return false;if(url.includes("#")){try{const linkUrl=new URL(url,window.location.origin);const currentUrl=new URL(window.location.href);let linkPath=linkUrl.pathname.replace(/\/$/,"")||"/";let currentPath=currentUrl.pathname.replace(/\/$/,"")||"/";if(linkPath==="/index")linkPath="/";if(currentPath==="/index")currentPath="/";if(linkPath===currentPath&&linkUrl.search===currentUrl.search)
return false;}catch(e){}}
if(url.includes("/logout")||url.includes("/auth/")||url.includes("/login")||url.includes("/register")||url.includes("/session")||url.includes("/auth/google")||url.includes("stop_simulating")||url.includes("stop_impersonating")||url.includes("impersonate")||url.includes("/integrations/"))
return false;if(link.hasAttribute("data-no-ajax")||link.hasAttribute("data-no-transition")||link.getAttribute("target")==="_blank"||link.getAttribute("target")==="_top")
return false;return true;}
window.shouldHandleLink=shouldHandleLink;const prefetchMap=new Map();let prefetchTimer=null;function preloadUrl(url){if(prefetchMap.has(url))return prefetchMap.get(url);const controller=new AbortController();const promise=fetch(url,{method:"GET",headers:{"X-Lavdin-Ajax":"true","X-Lavdin-Prefetch":"true","Cache-Control":"no-cache",},credentials:"include",signal:controller.signal,}).then((r)=>{if(!r.ok)throw new Error("Status "+r.status);const nonce=r.headers.get("X-Lavdin-Nonce");return r.text().then((html)=>({html,url:r.url,nonce}));}).catch((err)=>{prefetchMap.delete(url);return null;});prefetchMap.set(url,{promise,controller});setTimeout(()=>{if(prefetchMap.has(url))prefetchMap.delete(url);},5000);return prefetchMap.get(url);}
document.addEventListener("mouseover",(e)=>{const link=e.target.closest("a");if(link&&shouldHandleLink(link)){const urlStr=link.href;if(prefetchMap.has(urlStr))return;prefetchTimer=setTimeout(()=>{preloadUrl(urlStr);},65);}});document.addEventListener("mouseout",(e)=>{const link=e.target.closest("a");if(link&&prefetchTimer){clearTimeout(prefetchTimer);prefetchTimer=null;}});document.addEventListener("click",(e)=>{const link=e.target.closest("a");if(link&&shouldHandleLink(link)){e.preventDefault();loadPage(link.href);}});window.addEventListener("popstate",(e)=>{if(e.state&&e.state.lavdinChatState){window._lastAjaxUrl=window.location.href;return;}
const targetUrl=e.state&&e.state.url?e.state.url:window.location.href;try{const currentUrlObj=new URL(window._lastAjaxUrl||window.location.href,);const targetUrlObj=new URL(targetUrl,window.location.origin);let currentPath=currentUrlObj.pathname.replace(/\/$/,"")||"/";let targetPath=targetUrlObj.pathname.replace(/\/$/,"")||"/";if(currentPath==="/index")currentPath="/";if(targetPath==="/index")targetPath="/";if(currentPath===targetPath&&currentUrlObj.search===targetUrlObj.search){const hash=targetUrlObj.hash;if(hash){const targetEl=document.getElementById(hash.substring(1));if(targetEl){const headerOffset=100;const elementPosition=targetEl.getBoundingClientRect().top;const offsetPosition=elementPosition+window.pageYOffset-headerOffset;window.scrollTo({top:offsetPosition,behavior:"smooth"});}}else{window.scrollTo({top:0,behavior:"smooth"});document.documentElement.scrollTop=0;document.body.scrollTop=0;document.querySelectorAll(".main-content, .main-content-no-padding-top, .chat-page-main, .dashboard-main, .tenant-page",).forEach((el)=>(el.scrollTop=0));}
window._lastAjaxUrl=targetUrl;return;}}catch(err){}
if(e.state&&e.state.url){loadPage(e.state.url,false);}else{loadPage(window.location.href,false);}});history.replaceState({url:window.location.href},"",window.location.href);window._lastAjaxUrl=window.location.href;window.shouldHandleLink=shouldHandleLink;window.loadPage=loadPage;function relocateModals(){document.querySelectorAll(".main-content .modal").forEach((modal)=>{if(modal.parentElement!==document.body){document.body.appendChild(modal);}});}
if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",relocateModals);}else{relocateModals();}
document.addEventListener("click",function(e){const toggleBtn=e.target.closest('[data-bs-toggle="modal"], [data-bs-toggle="offcanvas"]',);if(toggleBtn){let targetSelector=toggleBtn.getAttribute("data-bs-target");if(!targetSelector||targetSelector==="#"){const href=toggleBtn.getAttribute("href");if(href&&href!=="#"&&href.startsWith("#")){targetSelector=href;}}
if(targetSelector&&targetSelector!=="#"){try{const targetEl=document.querySelector(targetSelector);if(!targetEl){console.warn(`[Lavdin AJAX] Prevented crash: Modal/Offcanvas target '${targetSelector}' not found in DOM.`,);e.preventDefault();e.stopPropagation();}}catch(err){}}}},true,);window.addEventListener("lavdin:pageLoaded",relocateModals);})();;(function(){"use strict";window.LavdinTransitions={hideLoader:function(){if(window.LavdinLoader&&window.LavdinLoader.full&&typeof window.LavdinLoader.full.hide==='function'){window.LavdinLoader.full.hide();}else{document.body.classList.remove('page-transitioning','is-transitioning','system-booting');const booter=document.getElementById('lavdin-booter');if(booter)booter.classList.add('hidden');const progress=document.getElementById('ld-progress');if(progress)progress.style.opacity='0';}},handleIntercept:function(event){const target=event.target.closest('a');if(!target||!target.href)return;if(target.target==='_blank'||target.hasAttribute('download'))return;if(target.href.startsWith('javascript:')||target.href.startsWith('mailto:')||target.href.startsWith('tel:'))return;try{const targetUrl=new URL(target.href,window.location.origin);const isInternal=targetUrl.origin===window.location.origin;if(!isInternal)return;const isSamePage=targetUrl.pathname===window.location.pathname&&targetUrl.search===window.location.search;if(isSamePage&&targetUrl.hash)return;if(typeof window.shouldHandleLink==='function'&&window.shouldHandleLink(target)){return;}
document.body.classList.add('page-transitioning','is-transitioning');if(window.LavdinLoader&&window.LavdinLoader.full){const booter=document.getElementById('lavdin-booter');if(booter&&booter.classList.contains('hidden')){window.LavdinLoader.full.show();}}}catch(e){console.warn("[LavdinTransitions] Error intercepting link:",e);}}};})();;(function(){"use strict";const initLayoutState=()=>{if(localStorage.getItem("lavdin_sidebar_collapsed")==="true"){document.body.classList.add("sidebar-collapsed");}else{document.body.classList.remove("sidebar-collapsed");}
const htmlCls=document.documentElement.classList;if(htmlCls.contains("dark-theme")){document.body.classList.replace("light-theme","dark-theme")||document.body.classList.add("dark-theme");}else if(htmlCls.contains("light-theme")){document.body.classList.replace("dark-theme","light-theme")||document.body.classList.add("light-theme");}
const saToolbox=document.getElementById("superadminFloatingToolbox");if(saToolbox){if(localStorage.getItem("sa_floating_toolbox")==="1"){saToolbox.classList.add("active");}else{saToolbox.classList.remove("active");}}};if(!window._lavdinLayoutBound){document.addEventListener("click",function(e){if(e.target.closest("#newsletterFocusLink")){const input=document.querySelector(".newsletter-input");if(input)input.focus();}
const mobileBottomToggle=e.target.closest("#nav-toggle-mobile-bottom, #nav-toggle-mobile-bottom-guest",);if(mobileBottomToggle){if(!mobileBottomToggle.hasAttribute("data-sidebar-toggle")){document.getElementById("nav-toggle")?.click();}}
const sidebarToggle=e.target.closest('[data-desktop-sidebar-toggle="sidebar"]',);if(sidebarToggle){e.preventDefault();e.stopPropagation();document.body.classList.toggle("sidebar-collapsed");localStorage.setItem("lavdin_sidebar_collapsed",document.body.classList.contains("sidebar-collapsed"),);}
if(e.target.closest("#saToolboxToggleBtn")){e.preventDefault();const tb=document.getElementById("superadminFloatingToolbox");if(tb){const newState=!tb.classList.contains("active");tb.classList.toggle("active",newState);localStorage.setItem("sa_floating_toolbox",newState?"1":"0");}}else if(e.target.closest("#closeSaToolboxBtn")){e.preventDefault();const tb=document.getElementById("superadminFloatingToolbox");if(tb){tb.classList.remove("active");localStorage.setItem("sa_floating_toolbox","0");}}
const helpTrigger=e.target.closest(".help-trigger[data-manual-page]");if(helpTrigger){e.preventDefault();const pageId=helpTrigger.getAttribute("data-manual-page");const modalEl=document.getElementById("manualHelpModal");if(!modalEl)return;if(typeof window.openModal==="function"){window.openModal("manualHelpModal");}else if(typeof bootstrap!=="undefined"){try{const modal=bootstrap.Modal.getOrCreateInstance(modalEl);modal.show();}catch(e){console.warn("LAVDIN: Failed to show modal via JS",e);}}
const iconEl=document.getElementById("manualHelpModalIcon");const titleEl=document.getElementById("manualHelpModalTitle");const contentEl=document.getElementById("manualHelpModalContent");if(iconEl)iconEl.className="fas fa-spinner fa-spin fa-xl";if(titleEl)titleEl.innerText="Načítavam...";if(contentEl)
contentEl.innerHTML='<div class="d-flex justify-content-center my-4"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Načítavam...</span></div></div>';fetch("/api/app/get-manual?page="+encodeURIComponent(pageId)).then((response)=>response.json()).then((data)=>{if(data.success){if(iconEl)iconEl.className=data.icon+" fa-xl";if(titleEl)titleEl.innerText=data.title;if(contentEl)contentEl.innerHTML=data.content;}else{if(iconEl)
iconEl.className="fas fa-exclamation-triangle fa-xl text-danger";if(titleEl)titleEl.innerText="Chyba";if(contentEl)
contentEl.innerHTML='<div class="alert alert-danger">'+
(data.error||"Nastala chyba pri načítavaní manuálu.")+"</div>";}}).catch((err)=>{console.error("Error fetching manual:",err);if(iconEl)iconEl.className="fas fa-wifi fa-xl text-warning";if(titleEl)titleEl.innerText="Chyba pripojenia";if(contentEl)
contentEl.innerHTML='<div class="alert alert-warning">Nepodarilo sa pripojiť k serveru. Skontrolujte svoje internetové pripojenie.</div>';});}
if(e.target.closest("#mobileUserPillBtn")){e.preventDefault();document.getElementById("mobileAccountPanel")?.classList.add("active");document.getElementById("mobileAccountBackdrop")?.classList.add("active");document.body.classList.add("mobile-panel-open");}
if(e.target.closest("#mobilePanelCloseBtn")||e.target.closest("#mobileAccountBackdrop")){e.preventDefault();document.getElementById("mobileAccountPanel")?.classList.remove("active");document.getElementById("mobileAccountBackdrop")?.classList.remove("active");document.body.classList.remove("mobile-panel-open");}
if(e.target.closest(".mobile-panel-nav-item")||e.target.closest(".mobile-panel-card")||e.target.closest(".simulate-tier-btn")||(e.target.closest(".mobile-panel-role-btn")&&e.target.tagName!=="BUTTON")){setTimeout(()=>{document.getElementById("mobileAccountPanel")?.classList.remove("active");document.getElementById("mobileAccountBackdrop")?.classList.remove("active");document.body.classList.remove("mobile-panel-open");},150);}
const lvSearch=e.target.closest("[data-lv-search]");if(lvSearch){e.preventDefault();const mode=lvSearch.getAttribute("data-lv-search");const palette=document.getElementById("commandPaletteModal");const spotlight=document.getElementById("searchEngineModal");const target=mode==="palette"&&palette?palette:spotlight;if(target&&typeof bootstrap!=="undefined"){target.addEventListener("shown.bs.modal",()=>{target.querySelector('input[name="q"], input[type="search"], input[type="text"]')?.focus();},{once:true},);bootstrap.Modal.getOrCreateInstance(target).show();}else{const fallback=lvSearch.getAttribute("data-lv-fallback");if(fallback)window.location.href=fallback;}}
if(e.target.closest("[data-lv-close-nav]")){const drawer=document.getElementById("main-nav");if(drawer&&drawer.classList.contains("show-menu")){if(window.LavdinUI&&typeof window.LavdinUI.toggleSidebar==="function"){window.LavdinUI.toggleSidebar(true);}else{document.getElementById("nav-close")?.click();}}}});document.addEventListener("submit",function(e){const form=e.target;if(form&&form.classList.contains("confirm-submit")){const msg=form.getAttribute("data-confirm-message")||"Naozaj chcete vykonať túto akciu?";if(!confirm(msg)){e.preventDefault();}}});document.addEventListener("error",function(e){if(e.target&&e.target.tagName==="IMG"&&(e.target.classList.contains("logo-img")||e.target.classList.contains("lv-brand__logo"))){e.target.src="/assets/images/brand/lavdin.webp";}},true,);document.addEventListener("show.bs.dropdown",function(e){const card=e.target.closest(".card");if(card)card.style.zIndex="1050";});document.addEventListener("hide.bs.dropdown",function(e){const card=e.target.closest(".card");if(card)card.style.zIndex="";});window._lavdinLayoutBound=true;}
if(window.IS_LOGGED_IN){let lastNotificationTotal=-1;window.updateGlobalNotifications=()=>{let resCount=0,chatCount=0,supportCount=0;const resEl=document.querySelector(".res-unread-count-badge");if(resEl&&resEl.style.display!=="none"){resCount=parseInt(resEl.textContent.replace("+",""))||0;}
const chatEl=document.querySelector(".unread-count-badge");if(chatEl&&chatEl.style.display!=="none"){chatCount=parseInt(chatEl.textContent.replace("+",""))||0;}
const supportEl=document.querySelector(".support-unread-badge");if(supportEl&&supportEl.style.display!=="none"){supportCount=parseInt(supportEl.textContent.replace("+",""))||0;}
const historyCount=window.lavdinHistoryUnreadCount||0;const total=resCount+chatCount+supportCount+historyCount;if(total===lastNotificationTotal&&!window._lavdinForceUpdateGlobalNotifications)return;window._lavdinForceUpdateGlobalNotifications=false;lastNotificationTotal=total;document.querySelectorAll(".global-notifications-badge").forEach((badge)=>{badge.style.transition="transform 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275), opacity 0.3s ease";if(total>0){badge.textContent=total>99?"99+":total;if(badge.style.display==="none"||!badge.style.display){badge.style.opacity="0";badge.style.transform="scale(0.5)";badge.style.display="inline-block";void badge.offsetWidth;}
badge.style.opacity="1";badge.style.transform="scale(1)";}else{if(badge.style.display!=="none"){badge.style.opacity="0";badge.style.transform="scale(0.5)";setTimeout(()=>{if(badge.style.opacity==="0")badge.style.display="none";},300);}}});};if(window._lavdinNotificationInterval){clearInterval(window._lavdinNotificationInterval);}
window._lavdinNotificationInterval=setInterval(window.updateGlobalNotifications,5000,);window.updateGlobalNotifications();}
if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",initLayoutState);}else{initLayoutState();}
window.addEventListener("lavdin:pageLoaded",initLayoutState);})();;document.addEventListener('DOMContentLoaded',()=>{document.body.classList.add('js-enabled')
if(window.LavdinUI){LavdinUI.initReveals()
LavdinUI.initHeader()
LavdinUI.checkAuthRedirect()}
if(window.LavdinTheme)LavdinTheme.init()
if(typeof window.initHelpTriggers==='function')window.initHelpTriggers()})
window.addEventListener('lavdin:pageLoaded',()=>{if(window.LavdinUI){LavdinUI.initReveals()
LavdinUI.initHeader()}
if(window.LavdinTheme)LavdinTheme.init()
if(typeof window.initHelpTriggers==='function')window.initHelpTriggers()})
window.addEventListener('pageshow',e=>{document.body.classList.add('js-enabled')
if(e.persisted){if(window.LavdinTransitions)LavdinTransitions.hideLoader()
if(window.LavdinUI)LavdinUI.initReveals()}})
if(!window._lavdinGlobalUIBound){window._lavdinGlobalUIBound=true
document.addEventListener('click',t=>{if(t.target.closest('.tour-popover, .tour-overlay, .tour-spotlight-hole, .tour-close-btn'))
return
if(t.target.matches('.custom-modal, .search-engine-overlay')){if(typeof window.closeModal==='function')window.closeModal(t.target)}
const sidebarTrigger=t.target.closest('#sidebarToggle, #sidebarToggleMobile, #sidebarCloseBtn, #nav-toggle, [data-sidebar-toggle]')
if(sidebarTrigger){t.preventDefault()
t.stopPropagation()
if(window.LavdinUI)LavdinUI.toggleSidebar(false)
return}
if('sidebarMask'===t.target.id||'nav-backdrop'===t.target.id||t.target.closest('#nav-close')){if(window.LavdinUI)LavdinUI.toggleSidebar(true)
return}
const themeToggle=t.target.closest('#themeToggleBtn, #themeToggleBtnGuest, #mobileThemeToggleBtn, #mobileHeaderThemeToggleBtn, #mobileNavThemeToggleBtn, .theme-toggle-container')
if(themeToggle&&window.LAVDIN&&window.LAVDIN.IS_TENANT_PAGE){t.preventDefault()
t.stopImmediatePropagation()
if(typeof Swal!=='undefined'){Swal.fire({icon:'warning',title:'Upozornenie',text:'Na stránkach s vlastným dizajnom je zmena režimu vypnutá',confirmButtonText:'Rozumiem',confirmButtonColor:'var(--bs-primary, #2563eb)'})}else if(typeof window.LavdinToast!=='undefined'){window.LavdinToast.warning('Na stránkach s vlastným dizajnom je zmena režimu vypnutá')}else{alert('Na stránkach s vlastným dizajnom je zmena režimu vypnutá')}
return}
const n=t.target.closest('button, a, .nav__link, .theme-icon-container, #nav-toggle, #themeToggleBtn, .admin-stat-card, #openSearchEngine')
if(n&&(n.matches('.nav__link')||n.matches('.nav-link')||n.matches('.dashboard-sidebar-brand'))){if(window.LavdinUI)LavdinUI.toggleSidebar(true)}
const i=document.querySelector('.dashboard-sidebar-show'),d=document.querySelector('.nav-open, .show-menu'),a=document.getElementById('sidebar')||document.getElementById('editModeSidebar'),e=document.getElementById('lavdin-nav-menu')||document.getElementById('main-nav')
if(i&&a&&!a.contains(t.target)){if(window.LavdinUI)LavdinUI.toggleSidebar(true)}else if(d&&e&&!e.contains(t.target)&&!t.target.closest('#header')){if(window.LavdinUI)LavdinUI.toggleSidebar(true)}
if(n){if(n.matches('.booking-auth-required')){t.preventDefault()
t.stopPropagation()
if(window.LavdinUI)LavdinUI.toggleSidebar(true)
if(typeof window.openModal==='function')
window.openModal('loginModal')}else if('openSearchEngine'===n.id){if(t.target.closest('.command-filters'))return
t.preventDefault()
const searchModal=document.getElementById('searchEngineModal')
const searchInput=document.querySelector('input[name="q"]')
if(searchModal){const bsModal=bootstrap.Modal.getOrCreateInstance(searchModal)
bsModal.show()
if(searchInput){searchModal.addEventListener('shown.bs.modal',()=>{searchInput.focus()},{once:true})}}}else if('closeSearchEngine'===n.id||'searchEngineModal'===n.id){if(typeof window.closeModal==='function')
window.closeModal('searchEngineModal')}else if(n.hasAttribute('data-modal-close')){if(typeof window.closeModal==='function')
window.closeModal(n.getAttribute('data-modal-close'))}else if(n.classList.contains('btn-favorite')||n.classList.contains('wishlist-btn')||n.classList.contains('btn-contact')){t.preventDefault()
const actionType=n.classList.contains('btn-favorite')||n.classList.contains('wishlist-btn')?'favorite':'contact'
const companyId=n.dataset.companyId||new URLSearchParams(window.location.search).get('id')||new URLSearchParams(window.location.search).get('company_id')||(typeof window.APP_COMPANY_ID!=='undefined'?window.APP_COMPANY_ID:null)
if(companyId&&window.LavdinSocial){LavdinSocial.handleActionClick(n,actionType,companyId)}else if(!window.IS_LOGGED_IN&&typeof window.openModal==='function'){window.openModal('loginModal')}}else if('addReviewBtn'===n.id||'openReviewModalBtn'===n.id||n.classList.contains('openReviewModalBtn')){t.preventDefault()
if(!window.IS_LOGGED_IN){if(typeof window.openModal==='function')
window.openModal('loginModal')
return}
if(typeof window.openModal==='function')
window.openModal('review-modal')}
if(!t.defaultPrevented&&window.LavdinTransitions){LavdinTransitions.handleIntercept(t)}}})
document.addEventListener('submit',e=>{if('heroLoginForm'===e.target.id&&window.LavdinAuth){LavdinAuth.handleClientLogin(e)}})
document.addEventListener('change',e=>{if(e.target&&e.target.id==='lavdin-language-selector'){const url='/api/app/set-locale?locale='+e.target.value;if(typeof window.loadPage==='function'){window.loadPage(url);}else{window.location.href=url;}}})};(()=>{if("undefined"===typeof window)return;const API_URL="/api/app/analytics";const startTime=Date.now();let exited=false;let exitDest=null;let clicks=[];let sessionId=sessionStorage.getItem("lavdin_analytics_sid");if(!sessionId){sessionId="sid_"+Math.random().toString(36).substring(2,15)+Date.now().toString(36);sessionStorage.setItem("lavdin_analytics_sid",sessionId);}
const pageViewId="pvid_"+Math.random().toString(36).substring(2,15)+Date.now().toString(36);function getUtmParams(){const params=new URLSearchParams(window.location.search);return{utm_source:params.get("utm_source")||null,utm_medium:params.get("utm_medium")||null,utm_campaign:params.get("utm_campaign")||null};}
const utmData=getUtmParams();function send(action,useBeacon=false){const elapsed=Math.round((Date.now()-startTime)/ 1000);const payload={action:action,page_view_id:pageViewId,session_id:sessionId,page_url:window.location.href,page_title:document.title,referrer:document.referrer,duration:elapsed,clicks_data:clicks,exit_destination:exitDest,utm_source:utmData.utm_source,utm_medium:utmData.utm_medium,utm_campaign:utmData.utm_campaign};if(useBeacon&&"function"===typeof navigator.sendBeacon){const blob=new Blob([JSON.stringify(payload)],{type:"application/json"});navigator.sendBeacon(API_URL,blob);}else if("function"===typeof fetch){fetch(API_URL,{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(payload),keepalive:true}).catch(()=>{});}}
function handleExit(){if(!exited){exited=true;send("exit",true);}}
function recordClick(evt){try{let target=evt.target;if(!target)return;let el=target;while(el&&el!==document.body){const tag=el.tagName;if(tag==="A"||tag==="BUTTON"||tag==="INPUT"||tag==="SELECT"){break;}
el=el.parentElement;}
const resolved=(el&&el!==document.body)?el:target;const tag=resolved.tagName;let href=null;if(tag==="A"){href=resolved.getAttribute("href");}else{const parentLink=resolved.closest("a");if(parentLink)href=parentLink.getAttribute("href");}
if(href&&!href.startsWith("javascript:")&&!href.startsWith("#")){exitDest=href;try{const a=document.createElement("a");a.href=href;exitDest=a.href;}catch(_){}}
let selector=tag.toLowerCase();if(resolved.id){selector+="#"+resolved.id;}else{const rawClass=typeof resolved.className==='string'?resolved.className:'';if(rawClass){const classes=rawClass.trim().split(/\s+/).filter(c=>c&&!c.includes(':'));if(classes.length)selector+="."+classes.join('.');}}
const text=(resolved.innerText||resolved.value||"").trim().replace(/\s+/g," ").substring(0,100);clicks.push({tag:tag,selector:selector,text:text,href:href,time:Math.round((Date.now()-startTime)/ 1000)});if(clicks.length>50)clicks.shift();}catch(err){}}
window.lavdinTrackEvent=function(category,action,label,value){if(!category||!action)return;const payload={action:"event",page_view_id:pageViewId,session_id:sessionId,page_url:window.location.href,page_title:document.title,event_category:String(category).substring(0,100),event_action:String(action).substring(0,100),event_label:label?String(label).substring(0,255):null,event_value:parseInt(value,10)||1};if("function"===typeof fetch){fetch(API_URL,{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(payload),keepalive:true}).catch(()=>{});}};send("enter");if(window._lavdinAnalyticsHeartbeat)clearInterval(window._lavdinAnalyticsHeartbeat);window._lavdinAnalyticsHeartbeat=setInterval(function(){"use strict";if(!exited)send("heartbeat");},60000);if(!window._lavdinAnalyticsEventsBound){document.addEventListener("click",function(evt){if(window.requestIdleCallback){requestIdleCallback(()=>recordClick(evt),{timeout:200});}else{setTimeout(()=>recordClick(evt),0);}},false);document.addEventListener("visibilitychange",function(){if(document.visibilityState==="hidden"){handleExit();}else{exited=false;}});window.addEventListener("pagehide",handleExit);window._lavdinAnalyticsEventsBound=true;}
function checkPurchaseConversion(){const el=document.getElementById("purchaseSuccessData");if(el){const txId=el.getAttribute("data-transaction-id");if(txId&&!el.dataset.fired){window.dataLayer=window.dataLayer||[];window.dataLayer.push({event:"purchase_success",value:parseFloat(el.getAttribute("data-value"))||20.00,currency:"EUR",transaction_id:txId,});el.dataset.fired="true";}}}
if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",checkPurchaseConversion);}else{checkPurchaseConversion();}
window.addEventListener("lavdin:pageLoaded",checkPurchaseConversion);})();;(function(){'use strict';window.LAVDIN=window.LAVDIN||{};const nonce=window.LAVDIN.NONCE||'';const isAuthPage=window.LAVDIN.IS_AUTH_PAGE||false;(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;if(nonce)t.setAttribute('nonce',nonce);y=l.getElementsByTagName(r)[0];if(y&&y.parentNode){y.parentNode.insertBefore(t,y);}else{document.head.appendChild(t);}})(window,document,"clarity","script","wxjo037swr");})();;function initCapacitorBridge(){if(window.Capacitor&&window.Capacitor.isNativePlatform()){console.log("[Lavdin] Native App Context Detected");document.body.classList.add("is-native-app");if(window.Capacitor.Plugins&&window.Capacitor.Plugins.Haptics){const bindHaptics=()=>{const triggerHaptic=()=>{window.Capacitor.Plugins.Haptics.impact({style:"light"}).catch((err)=>console.log("Haptics err:",err),);};const interactiveElements=document.querySelectorAll("button, .btn, a");interactiveElements.forEach((el)=>{if(!el.dataset.hapticsBound){el.addEventListener("click",triggerHaptic);el.dataset.hapticsBound="true";}});};bindHaptics();if(!window._capacitorObserverBound){const observer=new MutationObserver((mutations)=>{let shouldRebind=false;for(let mutation of mutations){if(mutation.addedNodes.length>0){shouldRebind=true;break;}}
if(shouldRebind)bindHaptics();});observer.observe(document.body,{childList:true,subtree:true});window._capacitorObserverBound=true;}}}}
if(document.readyState==="loading"){window.addEventListener("DOMContentLoaded",initCapacitorBridge);}else{initCapacitorBridge();}
window.addEventListener("lavdin:pageLoaded",initCapacitorBridge);;function initLoginConfirmation(){if(typeof window.IS_LOGGED_IN==="undefined"||!window.IS_LOGGED_IN){return;}
let isPolling=false;let activeChallengeId=null;let consecutiveErrors=0;const pollChallenges=async()=>{if(isPolling||activeChallengeId)return;if(typeof document!=="undefined"&&document.hidden)return;if(typeof navigator!=="undefined"&&!navigator.onLine)return;isPolling=true;try{const res=await fetch("/api/security/pending-challenges",{headers:{"Accept":"application/json","X-Requested-With":"XMLHttpRequest"},credentials:"same-origin",cache:"no-store"});if(!res.ok){return;}
const data=await res.json();consecutiveErrors=0;let challenge=null;const challengesList=data.challenges||data.data?.challenges;if(Array.isArray(challengesList)&&challengesList.length>0){challenge=challengesList[0];}else if(data.data?.has_challenge&&(data.data.challenge_id||data.data.id)){challenge={id:data.data.challenge_id||data.data.id,ip_address:data.data.ip_address||'',browser_os:data.data.browser_os||'Neznáme zariadenie',created_at:data.data.created_at||new Date().toISOString()};}
if(challenge){showChallengeModal(challenge);}}catch(err){consecutiveErrors++;if(err&&err.name==='AbortError')return;if(consecutiveErrors===1){console.warn("[Lavdin] Login challenge check unavailable:",err?.message||err);}}finally{isPolling=false;}};const showChallengeModal=(challenge)=>{activeChallengeId=challenge.id;const existing=document.getElementById("loginConfirmationModal");if(existing){if(typeof bootstrap!=="undefined"){const oldModal=bootstrap.Modal.getInstance(existing);if(oldModal)oldModal.dispose();}
existing.remove();document.querySelectorAll(".modal-backdrop").forEach((b)=>b.remove());}
const modalHtml=`
            <div class="modal fade" id="loginConfirmationModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 shadow-lg">
                        <div class="modal-header border-0 bg-primary bg-opacity-10 text-primary">
                            <h5 class="modal-title fw-bold">
                                <i class="fas fa-shield-alt me-2"></i> Nové prihlásenie
                            </h5>
                        </div>
                        <div class="modal-body text-center p-4">
                            <div class="mb-4">
                                <div class=" rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                                    <i class="fas fa-laptop text-muted fa-2x"></i>
                                </div>
                                <h5 class="fw-bold mb-1">Niekto sa pokúša prihlásiť</h5>
                                <p class="text-muted small mb-0">do vášho účtu z nového zariadenia.</p>
                            </div>
                            
                            <div class=" rounded-3 p-3 text-start mb-4">
                                <div class="d-flex align-items-center mb-2">
                                    <i class="fas fa-globe text-muted me-2" style="width: 20px"></i>
                                    <span class="small fw-500">${challenge.ip_address}</span>
                                </div>
                                <div class="d-flex align-items-center mb-2">
                                    <i class="fas fa-desktop text-muted me-2" style="width: 20px"></i>
                                    <span class="small fw-500">${challenge.browser_os}</span>
                                </div>
                                <div class="d-flex align-items-center">
                                    <i class="far fa-clock text-muted me-2" style="width: 20px"></i>
                                    <span class="small fw-500">${new Date(challenge.created_at).toLocaleTimeString("sk-SK")}</span>
                                </div>
                            </div>
                            
                            <p class="small fw-bold mb-4 text-dark">Ste to vy?</p>
                            
                            <div class="d-flex gap-2">
                                <button type="button" id="btnDenyChallenge" class="btn btn-outline-danger w-50 py-2 fw-bold">
                                    <i class="fas fa-times me-1"></i> Zamietnuť
                                </button>
                                <button type="button" id="btnApproveChallenge" class="btn btn-success w-50 py-2 fw-bold">
                                    <i class="fas fa-check me-1"></i> Povoliť
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;document.body.insertAdjacentHTML("beforeend",modalHtml);const modalEl=document.getElementById("loginConfirmationModal");document.getElementById("btnDenyChallenge").addEventListener("click",()=>{respondToChallenge(challenge.id,"deny");});document.getElementById("btnApproveChallenge").addEventListener("click",()=>{respondToChallenge(challenge.id,"approve");});if(typeof bootstrap!=="undefined"){const modal=new bootstrap.Modal(modalEl);modal.show();}else{modalEl.classList.add("show");modalEl.style.display="block";const backdrop=document.createElement("div");backdrop.className="modal-backdrop fade show";document.body.appendChild(backdrop);}};window.respondToChallenge=async(challengeId,action)=>{const btnApprove=document.getElementById("btnApproveChallenge");const btnDeny=document.getElementById("btnDenyChallenge");if(btnApprove)btnApprove.disabled=true;if(btnDeny)btnDeny.disabled=true;if(action==="approve"&&btnApprove){btnApprove.innerHTML='<i class="fas fa-spinner fa-spin me-1"></i> Povoľujem...';}else if(action==="deny"&&btnDeny){btnDeny.innerHTML='<i class="fas fa-spinner fa-spin me-1"></i> Zamietam...';}
try{const formData=new FormData();formData.append("challenge_id",challengeId);formData.append("action",action==="deny"?"reject":action);formData.append("csrf_token",document.querySelector('meta[name="csrf-token"]')?.content||""||"",);const res=await fetch("/api/security/device-approve",{method:"POST",body:formData,});const data=await res.json();if(data.success){const modalEl=document.getElementById("loginConfirmationModal");if(typeof bootstrap!=="undefined"&&modalEl){const modal=bootstrap.Modal.getInstance(modalEl);if(modal){modalEl.addEventListener("hidden.bs.modal",()=>{modal.dispose();modalEl.remove();document.querySelectorAll(".modal-backdrop").forEach((b)=>b.remove());document.body.classList.remove("modal-open");document.body.style.removeProperty("overflow");document.body.style.removeProperty("padding-right");},{once:true},);modal.hide();}else{modalEl.remove();document.querySelectorAll(".modal-backdrop").forEach((b)=>b.remove());}}else if(modalEl){modalEl.remove();document.querySelectorAll(".modal-backdrop").forEach((b)=>b.remove());}
if(action==="approve"){console.log("Prihlásenie povolené.");}}else{alert(data.error||"Nastala chyba pri odpovedi na výzvu.");if(btnApprove){btnApprove.disabled=false;btnApprove.innerHTML='<i class="fas fa-check me-1"></i> Povoliť';}
if(btnDeny){btnDeny.disabled=false;btnDeny.innerHTML='<i class="fas fa-times me-1"></i> Zamietnuť';}}}catch(err){console.error("Error responding to challenge",err);alert("Chyba spojenia.");if(btnApprove){btnApprove.disabled=false;btnApprove.innerHTML='<i class="fas fa-check me-1"></i> Povoliť';}
if(btnDeny){btnDeny.disabled=false;btnDeny.innerHTML='<i class="fas fa-times me-1"></i> Zamietnuť';}}finally{activeChallengeId=null;}};if(window._lavdinChallengePoller)
clearInterval(window._lavdinChallengePoller);window._lavdinChallengePoller=setInterval(()=>{if(typeof document!=="undefined"&&!document.hidden){pollChallenges();}},10000);let pusherRetries=0;const bindPusher=()=>{if(window.lavdinGlobalPusher&&window.LAVDIN_PUSHER&&window.LAVDIN_PUSHER.channel){const channel=window.lavdinGlobalPusher.subscribe(window.LAVDIN_PUSHER.channel,);channel.unbind("new_login_challenge");channel.bind("new_login_challenge",(challenge)=>{if(!activeChallengeId||activeChallengeId!==challenge.id){showChallengeModal(challenge);}});}else if(pusherRetries<20){pusherRetries++;setTimeout(bindPusher,1500);}};bindPusher();}
if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",initLoginConfirmation);}else{initLoginConfirmation();}
window.addEventListener("lavdin:pageLoaded",initLoginConfirmation);;