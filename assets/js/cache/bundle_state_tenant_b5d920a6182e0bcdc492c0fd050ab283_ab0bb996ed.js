(function(){function initServiceFilter(){const searchInput=document.getElementById('serviceSearchInput');const filterButtons=document.querySelectorAll('.nav-link-pill[data-category], [data-category]');const serviceRows=document.querySelectorAll('.service-row-premium, .svc-item');const categoryGroups=document.querySelectorAll('.service-category-group');if(!searchInput&&filterButtons.length===0)return;function filterServices(){const searchTerm=searchInput?searchInput.value.toLowerCase().trim():'';const activeBtn=document.querySelector('.nav-link-pill.active, [data-category].active');const activeCategory=activeBtn?activeBtn.getAttribute('data-category'):'all';serviceRows.forEach(row=>{const rowSearchText=row.getAttribute('data-search-term')||'';const rowGroup=row.closest('.service-category-group');const rowCategory=rowGroup?rowGroup.getAttribute('data-cat-slug'):'';const matchesSearch=rowSearchText.includes(searchTerm);const matchesCategory=activeCategory==='all'||rowCategory===activeCategory;row.style.display=(matchesSearch&&matchesCategory)?'':'none';});categoryGroups.forEach(group=>{const rows=Array.from(group.querySelectorAll('.service-row-premium'));const hasVisibleRows=rows.some(r=>r.style.display!=='none');group.style.display=hasVisibleRows?'':'none';});}
if(searchInput&&!searchInput.dataset.filterInit){searchInput.addEventListener('input',filterServices);searchInput.dataset.filterInit='true';}
filterButtons.forEach(btn=>{if(!btn.dataset.filterInit){btn.addEventListener('click',(e)=>{filterButtons.forEach(b=>b.classList.remove('active'));e.currentTarget.classList.add('active');filterServices();});btn.dataset.filterInit='true';}});}
if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',initServiceFilter);}else{initServiceFilter();}
window.addEventListener('lavdin:pageLoaded',initServiceFilter);})();window.LavdinToast=window.LavdinToast||(function(){let toastMixIn=null;function getToastMixin(){if(!toastMixIn&&typeof Swal!=='undefined'){toastMixIn=Swal.mixin({toast:true,position:'top-end',showConfirmButton:false,timer:3000,timerProgressBar:true,background:'var(--color-bg-main)',color:'var(--color-text-main)',didOpen:(toast)=>{toast.addEventListener('mouseenter',Swal.stopTimer);toast.addEventListener('mouseleave',Swal.resumeTimer);}});}
return toastMixIn;}
return{success:function(message,title=''){const t=getToastMixin();if(t)t.fire({icon:'success',title:title||message,text:title?message:''});else console.log('Success:',message);},error:function(message,title=''){const t=getToastMixin();if(t)t.fire({icon:'error',title:title||message,text:title?message:''});else console.error('Error:',message);},info:function(message,title=''){const t=getToastMixin();if(t)t.fire({icon:'info',title:title||message,text:title?message:''});else console.info('Info:',message);}};})();if(typeof window.LavdinDOMReady==='function'){window.LavdinDOMReady(()=>{document.addEventListener('keydown',(e)=>{if((e.metaKey||e.ctrlKey)&&e.key==='k'){e.preventDefault();const searchModalEl=document.getElementById('searchEngineModal');if(searchModalEl){if(typeof bootstrap!=='undefined'){const modalInstance=bootstrap.Modal.getOrCreateInstance(searchModalEl);modalInstance.show();searchModalEl.addEventListener('shown.bs.modal',()=>{const input=searchModalEl.querySelector('input[name="q"]');if(input)input.focus();},{once:true});}}}});});}
if(typeof window.LavdinDOMReady==='function'){window.LavdinDOMReady(()=>{const forms=document.querySelectorAll('.needs-validation, form');forms.forEach(form=>{if(form.id==='classicSearchForm'||form.getAttribute('method')==='GET')return;const inputs=form.querySelectorAll('input, select, textarea');inputs.forEach(input=>{input.addEventListener('input',()=>{if(input.classList.contains('is-invalid')){input.classList.remove('is-invalid');if(input.checkValidity()){input.classList.add('is-valid');}}});input.addEventListener('blur',()=>{if(input.value.trim()!==''){if(!input.checkValidity()){input.classList.add('is-invalid');input.classList.remove('is-valid');}else{input.classList.remove('is-invalid');input.classList.add('is-valid');}}});});form.addEventListener('submit',(event)=>{if(!form.checkValidity()){event.preventDefault();event.stopPropagation();inputs.forEach(input=>{if(!input.checkValidity()){input.classList.add('is-invalid');}});if(window.LavdinToast){window.LavdinToast.error('Prosím, skontrolujte chyby vo formulári.','Chyba validácie');}}
form.classList.add('was-validated');},false);});});};var LavdinReviews={init:()=>{document.addEventListener("click",(e)=>{var star=e.target.closest(".rating-select i, .rating-select svg, .rating-select path");if(star){var container=e.target.closest(".rating-select");var ratingInput=document.getElementById("review-rating");let ratingNode=star.closest('[data-rating]');let ratingValue=ratingNode?ratingNode.dataset.rating:null;if(!ratingValue&&container){let siblings=Array.from(container.children);let index=siblings.indexOf(star.closest('svg, i'));if(index!==-1){ratingValue=index+1;}}
if(ratingValue&&ratingInput){ratingInput.value=ratingValue;}
if(container&&ratingValue){let newHtml="";for(let i=1;i<=5;i++){newHtml+=`<i class="${i <= parseInt(ratingValue, 10) ? 'fas' : 'far'} fa-star" data-rating="${i}"></i>\n`;}
container.innerHTML=newHtml;if(window.FontAwesome&&window.FontAwesome.dom){window.FontAwesome.dom.i2svg({node:container});}}}
var closeBtn=e.target.closest(".close-btn");if(closeBtn){var modal=e.target.closest(".custom-modal, .modal, #review-modal, #searchEngineModal");if(modal&&window.closeModal){window.closeModal(modal);}}
var openBtn=e.target.closest("#addReviewBtn, #openReviewModalBtn, .openReviewModalBtn");if(openBtn){e.preventDefault();if(typeof window.openModal==="function"){if(!window.IS_LOGGED_IN){window.openModal("loginModal");}else{window.openModal("review-modal");}}}});document.addEventListener("submit",async(e)=>{if("review-form"===e.target.id){e.preventDefault();var form=e.target;var btn=form.querySelector('button[type="submit"]');var msg=document.getElementById("review-message");var compId=document.getElementById("review-company-id")?.value;var rating=document.getElementById("review-rating")?.value;var comment=document.getElementById("review-comment")?.value;if(rating){if(btn){btn.disabled=true;btn.innerHTML='<i class="fas fa-spinner fa-spin me-2"></i> Odosielam...';}
try{var csrfElement=document.querySelector('meta[name="csrf-token"]');var csrfToken=csrfElement?csrfElement.content:"";var res=await fetch("/api/reviews/submit",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify({company_id:compId,rating:rating,comment:comment,csrf_token:csrfToken,}),});var data=await res.json();if((data?.community_acceptance_required||data?.data?.community_acceptance_required)&&window.promptCommunityRules){window.promptCommunityRules(()=>{document.getElementById("review-form").dispatchEvent(new Event('submit',{cancelable:true,bubbles:true}));});if(btn){btn.disabled=false;btn.innerHTML="Odoslať recenziu";}
return;}
if(!data?.success){throw new Error(data?.error||"Zlyhalo odoslanie.");}
if(msg){msg.textContent="Ďakujeme za vašu recenziu!";msg.className="mt-3 alert alert-success small fw-bold text-center";msg.classList.remove("d-none");}
setTimeout(()=>{location.reload();},1500);}catch(err){if(btn){btn.disabled=false;btn.innerHTML="Odoslať recenziu";}
if(msg){msg.textContent=err.message;msg.className="mt-3 alert alert-danger small fw-bold text-center";msg.classList.remove("d-none");}}}else{alert("Prosím vyberte hodnotenie.");}}});},};LavdinReviews.init();;class LavdinLandingManager{constructor(){this.utils={escapeHtml:(str)=>{if(!str)return"";return String(str).replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;").replace(/'/g,"&#039;");},resolveMediaPath:(path)=>{if(!path)return"";if(path.startsWith("http://")||path.startsWith("https://")||path.startsWith("/"))
return path;return path.startsWith("assets/")?"/"+path:"/app/client/admin/"+path;},formatReviewsCount:(count)=>{if(count==null||count==="")return"";count=String(count).trim();return/[a-zA-Z]/.test(count)?count:`(${count} recenzii)`;},formatStars:(rating)=>{const max=Math.max(0,Math.min(5,parseInt(rating,10)||0));return Array(5).fill(0).map((_,i)=>`<i class="${i < max ? "fas" : "far"} fa-star"></i>`).join("");},formatReviewName:(review)=>{if(review?.name?.trim())return review.name.trim();if(review?.email)return String(review.email).split("@")[0];return"Zákazník";},formatReviewInitials:(name)=>{const parts=String(name||"").trim().split(/\s+/).filter(Boolean);if(parts.length){return parts.slice(0,2).map((p)=>p[0].toUpperCase()).join("");}
return"??";},getAuthValue:(key)=>{let val;try{val=localStorage.getItem(key)||sessionStorage.getItem(key);}catch(e){val=sessionStorage.getItem(key);}
if(!val){if(key==="logged_user_id")return window.LOGGED_USER_ID||null;if(key==="logged_user_name")
return window.LOGGED_USER_NAME||null;}
return val;},setAuthValue:(key,value)=>{try{localStorage.setItem(key,value);}catch(e){}
try{sessionStorage.setItem(key,value);}catch(e){}},removeAuthValue:(key)=>{try{localStorage.removeItem(key);}catch(e){}
try{sessionStorage.removeItem(key);}catch(e){}},};this.init();}
init(){if(!window.location.hostname.startsWith("panel.")){if(document.body.classList.contains("tenant-page")){if(window.LavdinLoader)window.LavdinLoader.hide();}else{this.hydrateProfile();}
this.initNewsletter();this.initUserMenu();}
this.bindGlobalEvents();}
updateActionBtnUI(btn,isActive,type){if(!btn)return;const icon=btn.querySelector("i");const span=btn.querySelector("span");if(type==="favorite"){btn.classList.toggle("is-favorite",isActive);if(icon)
icon.className=isActive?"fas fa-heart text-danger me-2":"far fa-heart me-2";if(span)
span.textContent=isActive?"Odobrať z obľúbených":"Pridať do obľúbených";}else{btn.classList.toggle("is-contact",isActive);if(icon)
icon.className=isActive?"fas fa-address-book text-primary me-2":"far fa-address-book me-2";if(span)span.textContent=isActive?"V kontaktoch":"Kontakty";btn.style.background=isActive?"rgba(37, 99, 235, 0.1)":"";btn.style.borderColor=isActive?"rgba(37, 99, 235, 0.5)":"";}}
async hydrateProfile(){try{const res=await fetch("/api/company/profile",{credentials:"include",});const data=await res.json();if(window.LavdinLoader)window.LavdinLoader.hide();if(!data?.success||!data.data)return;const profile=data.data;const companyId=profile.company_id||profile.id;const setText=(selector,text)=>{document.querySelectorAll(selector).forEach((el)=>(el.textContent=text||""));};setText("#properties_hero_name",profile.hero_title);setText(".hero-text h1",profile.hero_title);setText(".hero-text .badge",profile.hero_badge);setText(".hero-description",profile.hero_description);setText(".rating .rating-text",profile.hero_rating);setText(".review-count",this.utils.formatReviewsCount(profile.hero_reviews_count),);setText(".about-left h3",profile.about_title);setText(".services .section-label",profile.services_label);setText(".services h2",profile.services_title);const mapEl=document.getElementById("company-map");if(mapEl&&profile.contact_address){mapEl.style.display="block";mapEl.src=`https://maps.google.com/maps?q=${encodeURIComponent(profile.contact_address)}&t=&z=13&ie=UTF8&iwloc=&output=embed`;}
document.querySelectorAll("[data-editable-field]").forEach((el)=>{const field=el.getAttribute("data-editable-field");if(profile[field]){const val=this.utils.escapeHtml(profile[field]);el.innerHTML=field.includes("text")||field.includes("address")?val.replace(/\n/g,"<br>"):val;}});if(profile.hero_title)document.title=profile.hero_title+" - Lavdin";const heroImg=profile.banner_image||profile.hero_image;if(heroImg){const imgEl=document.querySelector(".hero-image");if(imgEl)imgEl.src=this.utils.resolveMediaPath(heroImg);}
this.renderContactHours(profile.contact_hours);this.checkCrmStatus(companyId);this.renderShowcase(companyId);this.renderReviews(companyId);this.fetchEmployees(companyId);}catch(e){if(window.LavdinLoader)window.LavdinLoader.hide();console.error("Profile hydration failed",e);}}
renderContactHours(rawHours){if(!rawHours)return;let hoursList=null;if(typeof rawHours==="string"){hoursList=rawHours.split(/\r?\n/).map((row)=>row.trim()).filter(Boolean).map((row)=>{const parts=row.split(/\s+/);return parts.length<2?{label:row,time:""}:{label:parts.shift(),time:parts.join(" ")};});}else{const daysMap={1:"Pondelok",2:"Utorok",3:"Streda",4:"Štvrtok",5:"Piatok",6:"Sobota",7:"Nedeľa",monday:"Pondelok",tuesday:"Utorok",wednesday:"Streda",thursday:"Štvrtok",friday:"Piatok",saturday:"Sobota",sunday:"Nedeľa",};const items=[];["monday","tuesday","wednesday","thursday","friday","saturday","sunday","1","2","3","4","5","6","7",].forEach((key)=>{if(Object.prototype.hasOwnProperty.call(rawHours,key)){const val=rawHours[key];if(!val)return;if(typeof val==="string"){items.push({label:daysMap[key]||key,time:val});}else{const tStart=val.start||val.open||val.from||"";const tEnd=val.end||val.close||val.to||"";if(tStart||tEnd){items.push({label:daysMap[key]||key,time:tStart&&tEnd?`${tStart}-${tEnd}`:tStart||tEnd,});}}}});hoursList=items.length?items:null;}
if(hoursList){document.querySelectorAll(".contact .hours-list, footer .hours-list").forEach((container)=>{container.innerHTML=hoursList.map((item)=>{let t=item.time||"";if(t.includes("-")){const parts=t.split("-").map((p)=>p.trim());if(parts.length>=2){t=`${parts[0]} <span class="hours-divider"></span> ${parts.slice(1).join("-")}`;}}
return`<div class="hours-row"><span>${item.label}</span><span class="hours-time">${t}</span></div>`;}).join("");});}}
checkCrmStatus(companyId){if(!this.utils.getAuthValue("logged_user_id")||!companyId)return;["favorite","contact"].forEach((type)=>{const btn=document.querySelector(type==="favorite"?".btn-favorite":".btn-contact",);if(!btn)return;const endpoint=type==="favorite"?"/api/crm/is-favorite":"/api/crm/is-contact";fetch(`${endpoint}?company_id=${encodeURIComponent(companyId)}`,{credentials:"include",}).then((res)=>res.json()).then((data)=>{const isActive=data?.success&&data.data&&(data.data.is_favorite||data.data.is_contact);this.updateActionBtnUI(btn,!!isActive,type);}).catch(()=>{});});}
async renderShowcase(companyId){const grid=document.getElementById("showcase-services-grid");const container=document.getElementById("showcase-services-container");if(!grid)return;if(container)container.classList.remove("d-none");if(grid.children.length===0){grid.innerHTML=Array(3).fill(0).map(()=>`
                <div class="col-md-4 mb-4">
                    <div class="glass-reborn p-3 h-100">
                        <div class="skeleton mb-3" style="height: 200px; border-radius: 5px;"></div>
                        <div class="skeleton skeleton-text mb-2"></div>
                        <div class="skeleton skeleton-text w-50 mb-3"></div>
                        <div class="skeleton" style="height: 48px; border-radius: 5px;"></div>
                    </div>
                </div>
            `,).join("");try{const url="/api/company/showcase"+
(companyId?"?company="+encodeURIComponent(companyId):"");const res=await fetch(url,{credentials:"include"});const data=await res.json();const items=Array.isArray(data)?data:data?.data&&Array.isArray(data.data)?data.data:[];if(items.length){if(container)container.classList.remove("d-none");grid.innerHTML=items.map((item)=>`
                        <div class="col-md-4 mb-4">
                            <div class="glass-reborn h-100 overflow-hidden border-0 shadow-sm transition-all hover-translate-up d-flex flex-column">
                                <div class="service-img-wrapper" style="height: 200px; overflow: hidden; flex-shrink: 0;">
                                    <img src="${this.utils.resolveMediaPath(item.image_url) || "https://images.unsplash.com/photo-1570172619644-dfd03ed5d881?w=400&q=80"}" alt="${this.utils.escapeHtml(item.title) || ""}" style="width: 100%; height: 100%; object-fit: cover;">
                                </div>
                                <div class="service-content p-4 d-flex flex-column">
                                    <h4 class="fw-bold mb-2 text-main" style="font-family: var(--font-heading);">${this.utils.escapeHtml(item.title) || "Služba"}</h4>
                                    ${item.subtitle ? `<div class="text-muted mb-3 small fw-medium">${this.utils.escapeHtml(item.subtitle)}</div>` : ""}
                                    ${item.description ? `<p class="text-muted mb-4 small line-clamp-3">${this.utils.escapeHtml(item.description)}</p>` : ""}
                                    <div class="service-footer mt-auto">
                                        ${item.price ? `<div class="fw-bold text-main fs-5">${this.utils.escapeHtml(item.price)}</div>` : ""}
                                        <a href="${companyId ? "/booking?company=" + encodeURIComponent(companyId) : "/booking"}" class="btn-reborn btn-reborn-primary w-100 py-3">Rezervovať</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `,).join("");}else{if(container)container.classList.add("d-none");grid.innerHTML="";}}catch(e){console.error("Error loading showcase",e);grid.innerHTML="";}}}
async renderReviews(companyId){}
async fetchEmployees(companyId){const select=document.getElementById("booking-employee");const dateInput=document.getElementById("booking-date");if(!select||!companyId)return;if(dateInput)dateInput.value=new Date().toISOString().split("T")[0];try{const res=await fetch("/api/company/employees?company_id="+encodeURIComponent(companyId),);const data=await res.json();if(data.success&&data.data?.length){select.innerHTML='<option value="">Vyberte špecialistu...</option>'+
data.data.map((emp)=>`<option value="${emp.id}">${emp.firstname} ${emp.lastname}</option>`,).join("");}}catch(e){}}
initNewsletter(){const form=document.querySelector(".newsletter-form");if(!form)return;form.addEventListener("submit",async(e)=>{e.preventDefault();const input=form.querySelector(".newsletter-input");const email=input?.value.trim();let msgEl=form.querySelector(".newsletter-message");if(!msgEl){msgEl=document.createElement("div");msgEl.className="newsletter-message mt-2 small";form.appendChild(msgEl);}
if(/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)){try{const res=await fetch("/api/marketing/subscribe",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify({email:email,csrf_token:(document.querySelector('meta[name="csrf-token"]')?.content||'')||(document.querySelector('meta[name="csrf-token"]')?.content||'')||"",}),});const data=await res.json();msgEl.textContent=data?.success?data.data?.message||"Ďakujeme!":data?.error||"Zlyhalo.";msgEl.style.color=data?.success?"var(--success)":"var(--danger)";if(data?.success&&input)input.value="";}catch(err){msgEl.textContent="Nepodarilo sa odoslať.";msgEl.style.color="var(--danger)";}}else{msgEl.textContent="Zadajte platný email.";msgEl.style.color="var(--danger)";}});}
initUserMenu(){const userId=this.utils.getAuthValue("logged_user_id");const userName=this.utils.getAuthValue("logged_user_name");const menu=document.getElementById("user-menu");if(menu){menu.style.cursor="pointer";const nameEl=document.getElementById("user-name");if(nameEl){nameEl.textContent=userId?"VITAJ, "+(userName||"Používateľ"):"PRIHLÁSIŤ SA";}}
const logoutBtn=document.querySelector(".logout-btn");if(logoutBtn)logoutBtn.style.display=userId?"":"none";}
async handleActionClick(btn,type,companyId){if(!this.utils.getAuthValue("logged_user_id")){this.utils.setAuthValue("redirect_after_login",window.location.href);window.location.href="/login";return;}
const icon=btn.querySelector("i");const origClass=icon?.className;if(icon)icon.className="fas fa-spinner fa-spin me-2";try{const endpoint=type==="favorite"?"/api/crm/toggle-favorite":"/api/crm/toggle-contact";const res=await fetch(endpoint,{method:"POST",headers:{"Content-Type":"application/json"},credentials:"include",body:JSON.stringify({company_id:companyId,csrf_token:(document.querySelector('meta[name="csrf-token"]')?.content||'')||(document.querySelector('meta[name="csrf-token"]')?.content||'')||"",}),});if(!res.ok)throw new Error("HTTP error! status: "+res.status);const data=await res.json();if(data?.success){this.updateActionBtnUI(btn,data.data.status==="added",type);}else{console.error("Action failed:",data?.error||"Unknown error");if(icon)icon.className=origClass;alert(data?.error||"Operácia zlyhala. Skúste to prosím znova.");}}catch(e){console.error("Fetch error for action:",e);if(icon)icon.className=origClass;alert("Nepodarilo sa pripojiť k serveru. Skontrolujte prosím internetové pripojenie.",);}}
async loadUserOrders(){const userId=this.utils.getAuthValue("logged_user_id");if(!userId)return;const panel=document.getElementById("orders-panel");const overlay=document.getElementById("orders-overlay");const list=document.getElementById("orders-list");if(panel&&overlay&&list){panel.style.display="block";overlay.style.display="block";list.innerHTML='<div class="text-center p-3 text-muted">Načítavam...</div>';try{const res=await fetch("/api/reservation/my?user_id="+encodeURIComponent(userId),{credentials:"include"},);const data=await res.json();if(data?.success&&data.data?.length){list.innerHTML=data.data.map((order)=>`
                        <div class="order-card p-3 mb-2 border rounded-3">
                            <div class="fw-bold">${this.utils.escapeHtml(order.name) || "Služba"}</div>
                            <div class="text-muted small">${order.smallest_date || ""}${(order.smallest_start_time || "").slice(0, 5) ? " o " + (order.smallest_start_time || "").slice(0, 5) : ""}</div>
                        </div>
                    `,).join("");}else{list.innerHTML='<div class="text-muted p-3 text-center">Žiadne objednávky.</div>';}}catch(e){list.innerHTML='<div class="text-danger p-3 text-center">Nepodarilo sa načítať.</div>';}}}
async searchBookingSlots(btn){const companyId=document.getElementById("booking-company-id")?.value;const employeeId=document.getElementById("booking-employee")?.value;const dateStr=document.getElementById("booking-date")?.value;const grid=document.getElementById("booking-slots-grid");const container=document.getElementById("booking-slots-container");if(!employeeId||!dateStr){alert("Vyberte špecialistu a dátum.");return;}
btn.disabled=true;btn.innerHTML='<i class="fas fa-spinner fa-spin"></i>';if(container)container.style.display="block";if(grid)
grid.innerHTML='<div class="d-flex w-100 py-3 text-muted">Hľadám...</div>';try{const res=await fetch(`/api/reservation/available-slots?employee_id=${encodeURIComponent(employeeId)}&date=${encodeURIComponent(dateStr)}&duration=60`,);const data=await res.json();if(grid){if(data.success&&data.data?.slots?.length){grid.innerHTML=data.data.slots.map((slot)=>`
                        <a href="/booking?company=${encodeURIComponent(companyId)}&employee=${encodeURIComponent(employeeId)}&date=${encodeURIComponent(dateStr)}&time=${encodeURIComponent(slot)}" class="btn btn-outline-primary border-2 fw-bold text-decoration-none" style="width: 80px;">${slot}</a>
                    `,).join("");}else{grid.innerHTML='<div class="d-flex w-100 py-3 text-muted">Žiadne voľné termíny.</div>';}}}catch(e){if(grid)
grid.innerHTML='<div class="text-danger w-100 py-3 text-center">Chyba.</div>';}finally{btn.disabled=false;btn.innerHTML="Hľadať";}}
bindGlobalEvents(){document.addEventListener("click",(e)=>{if(e.target.closest("#user-menu")){this.loadUserOrders();}
if(e.target.closest("#orders-close")||e.target.closest("#orders-overlay")){const panel=document.getElementById("orders-panel");const overlay=document.getElementById("orders-overlay");if(panel)panel.style.display="none";if(overlay)overlay.style.display="none";}
if(e.target.closest(".logout-btn")){["logged_user_id","logged_user_name","logged_user_surname","redirect_after_login",].forEach(this.utils.removeAuthValue);window.location.href="/login/";}
const searchBtn=e.target.closest("#booking-search-btn");if(searchBtn){this.searchBookingSlots(searchBtn);}
const toggleEditBtn=e.target.closest("#toggleEditMode");const closeEditBtn=e.target.closest("#editModeClose");const sidebar=document.getElementById("editModeSidebar");if(toggleEditBtn&&sidebar){const isShowing=sidebar.classList.toggle("show");document.body.classList.toggle("edit-sidebar-active",isShowing);toggleEditBtn.classList.toggle("btn-active",isShowing);toggleEditBtn.innerHTML=isShowing?'<i class="fas fa-times me-2"></i> ZAVRIEŤ ÚPRAVY':'<i class="fas fa-edit me-2"></i> REŽIM ÚPRAV';}
if(closeEditBtn&&sidebar){sidebar.classList.remove("show");document.body.classList.remove("edit-sidebar-active");const mainToggle=document.getElementById("toggleEditMode");if(mainToggle){mainToggle.classList.remove("btn-active");mainToggle.innerHTML='<i class="fas fa-edit me-2"></i> REŽIM ÚPRAV';}}});}}
window.LavdinLandingInstance=new LavdinLandingManager();window.LavdinLanding={hydrateProfile:()=>window.LavdinLandingInstance.hydrateProfile(),initNewsletter:()=>window.LavdinLandingInstance.initNewsletter(),initUserMenu:()=>window.LavdinLandingInstance.initUserMenu(),handleActionClick:(btn,type,companyId)=>window.LavdinLandingInstance.handleActionClick(btn,type,companyId),Utils:window.LavdinLandingInstance.utils,};;document.addEventListener('DOMContentLoaded',function(){function handleHash(){var hash=window.location.hash;if(!hash)return;var tabMapping={'#sluzby':'#tab-services','#o-nas':'#tab-overview','#kontakt':'#tab-overview','#products':'#tab-overview'};var tabId=tabMapping[hash];if(tabId){var tabEl=document.querySelector(tabId);if(tabEl){var tab=new bootstrap.Tab(tabEl);tab.show();setTimeout(()=>{var target=document.querySelector(hash);if(target){target.scrollIntoView({behavior:'smooth',block:'start'});}},150);}}}
handleHash();window.addEventListener('hashchange',handleHash);document.querySelectorAll('#tenantNavbar .nav-link').forEach(link=>{link.addEventListener('click',function(e){var href=this.getAttribute('href');if(href&&href.startsWith('/#')&&window.location.pathname==='/'){e.preventDefault();window.history.pushState(null,null,href.substring(1));handleHash();}});});});;function initGalleryAndLightbox(){const filterBtns=document.querySelectorAll('[data-gallery-cat]');const galleryItems=document.querySelectorAll('[data-gallery-slug]');filterBtns.forEach(btn=>{if(!btn.dataset.galleryInit){btn.dataset.galleryInit='true';btn.addEventListener('click',function(){filterBtns.forEach(b=>b.classList.remove('active'));this.classList.add('active');const cat=this.getAttribute('data-gallery-cat');galleryItems.forEach(item=>{if(cat==='all'||item.getAttribute('data-gallery-slug')===cat){item.style.display='';}else{item.style.display='none';}});});}});const lb=document.getElementById('compactGalleryLightbox');if(!lb)return;const lbImg=document.getElementById('clImg');const lbCaption=document.getElementById('clCaption');const clClose=document.getElementById('clClose');const clPrev=document.getElementById('clPrev');const clNext=document.getElementById('clNext');let currentGalleryImages=[];let currentIndex=0;function updateGalleryImages(){currentGalleryImages=[];const visibleItems=document.querySelectorAll('.pm-gallery-item');visibleItems.forEach((el)=>{const col=el.closest('[data-gallery-slug]');if(col&&col.style.display!=='none'){currentGalleryImages.push({src:el.getAttribute('data-src'),title:el.getAttribute('data-title'),el:el});}});}
function showImage(index){if(currentGalleryImages.length===0)return;if(index<0)index=currentGalleryImages.length-1;if(index>=currentGalleryImages.length)index=0;currentIndex=index;const item=currentGalleryImages[currentIndex];lbImg.src=item.src;lbCaption.textContent=item.title||'';}
document.querySelectorAll('.pm-gallery-item').forEach(item=>{item.style.cursor='pointer';if(!item.dataset.lbInit){item.dataset.lbInit='true';item.addEventListener('click',function(){updateGalleryImages();const src=this.getAttribute('data-src');currentIndex=currentGalleryImages.findIndex(img=>img.src===src);if(currentIndex===-1)currentIndex=0;showImage(currentIndex);lb.classList.add('active');document.body.style.overflow='hidden';});}});function closeLb(){lb.classList.remove('active');document.body.style.overflow='';}
if(!lb.dataset.lbEventsInit){lb.dataset.lbEventsInit='true';if(clClose)clClose.addEventListener('click',closeLb);if(clPrev)clPrev.addEventListener('click',()=>showImage(currentIndex-1));if(clNext)clNext.addEventListener('click',()=>showImage(currentIndex+1));lb.addEventListener('click',function(e){if(e.target===lb||e.target.classList.contains('pm-lb-content')){closeLb();}});document.addEventListener('keydown',function(e){if(!lb.classList.contains('active'))return;if(e.key==='Escape')closeLb();if(e.key==='ArrowLeft')showImage(currentIndex-1);if(e.key==='ArrowRight')showImage(currentIndex+1);});}}
if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',initGalleryAndLightbox);}else{initGalleryAndLightbox();}
window.addEventListener('lavdin:pageLoaded',initGalleryAndLightbox);;window.enrollCourse=function(knowledgeId){if(!window.LAVDIN||!window.LAVDIN.IS_LOGGED_IN){if(typeof LavdinToast!=='undefined')LavdinToast.error('Pre zápis na kurz sa prosím prihláste.');else alert('Pre zápis na kurz sa prosím prihláste.');return;}
fetch('/api/customer/enroll-knowledge',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')||''},body:JSON.stringify({knowledge_id:knowledgeId})}).then(r=>r.json()).then(res=>{if(res.success){if(typeof LavdinToast!=='undefined')LavdinToast.success('Úspešne ste sa zapísali na kurz!');else alert('Úspešne ste sa zapísali na kurz!');setTimeout(()=>window.location.reload(),1500);}else{if(typeof LavdinToast!=='undefined')LavdinToast.error(res.message||res.error||'Nepodarilo sa zapísať na kurz.');else alert(res.message||res.error||'Nepodarilo sa zapísať na kurz.');}}).catch(err=>{console.error(err);if(typeof LavdinToast!=='undefined')LavdinToast.error('Chyba pri spracovaní zápisu.');else alert('Chyba pri spracovaní zápisu.');});};document.addEventListener('click',function(e){const btn=e.target.closest('.js-enroll-course');if(btn){e.preventDefault();window.enrollCourse(btn.dataset.id);}});;;(function(){if(window.lavdinProductsInitialized)return
window.lavdinProductsInitialized=true
let tenantCart=[]
function loadCart(){try{const stored=localStorage.getItem('lavdin_tenant_cart')
if(stored){tenantCart=JSON.parse(stored)}}catch(e){tenantCart=[]}
renderCart()}
function saveCart(){localStorage.setItem('lavdin_tenant_cart',JSON.stringify(tenantCart))
renderCart()}
function addToCart(productId,name,price){if(!window.LAVDIN||!window.LAVDIN.IS_LOGGED_IN){if(typeof LavdinToast!=='undefined')
LavdinToast.error('Pre pridanie do košíka sa prosím prihláste.')
else alert('Pre pridanie do košíka sa prosím prihláste.')
return}
productId=parseInt(productId,10)
price=parseFloat(price)
const existing=tenantCart.find(item=>item.product_id===productId)
if(existing){existing.quantity+=1}else{tenantCart.push({product_id:productId,name:name,price:price,quantity:1})}
saveCart()
if(typeof LavdinToast!=='undefined'){LavdinToast.success(name+' bol pridaný do košíka.')}
const offcanvasEl=document.getElementById('cartOffcanvas')
if(offcanvasEl){const bsOffcanvas=bootstrap.Offcanvas.getInstance(offcanvasEl)||new bootstrap.Offcanvas(offcanvasEl)
bsOffcanvas.show()}}
function updateCartQty(productId,delta){const item=tenantCart.find(i=>i.product_id===productId)
if(item){item.quantity+=delta
if(item.quantity<=0){tenantCart=tenantCart.filter(i=>i.product_id!==productId)}
saveCart()}}
function removeFromCart(productId){tenantCart=tenantCart.filter(i=>i.product_id!==productId)
saveCart()}
function renderCart(){const countBadge=document.getElementById('cartItemCount')
const emptyState=document.getElementById('cartEmptyState')
const itemsContainer=document.getElementById('cartItemsContainer')
const cartFooter=document.getElementById('cartFooter')
const totalAmount=document.getElementById('cartTotalAmount')
if(!countBadge||!itemsContainer)return
let totalQty=0
let totalPrice=0
let html=''
tenantCart.forEach(item=>{totalQty+=item.quantity
totalPrice+=item.price*item.quantity
html+=`
            <div class="d-flex align-items-center justify-content-between p-3 border-bottom border-light border-opacity-10">
                <div>
                    <h6 class="mb-1 fw-bold">${item.name}</h6>
                    <div class="text-primary fw-bold">${item.price.toFixed(
                      2
                    )} €</div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button class="btn btn-sm btn-outline-light px-2 cart-qty-btn" data-product-id="${
                      item.product_id
                    }" data-delta="-1">
                        <i class="fas fa-minus"></i>
                    </button>
                    <span class="fw-bold" style="min-width:20px;text-align:center;">${
                      item.quantity
                    }</span>
                    <button class="btn btn-sm btn-outline-light px-2 cart-qty-btn" data-product-id="${
                      item.product_id
                    }" data-delta="1">
                        <i class="fas fa-plus"></i>
                    </button>
                    <button class="btn btn-sm btn-danger ms-2 px-2 cart-remove-btn" data-product-id="${
                      item.product_id
                    }" title="Odstrániť">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        `})
if(totalQty>0){countBadge.textContent=totalQty
countBadge.style.display='block'
emptyState.style.display='none'
itemsContainer.innerHTML=html
itemsContainer.style.display='block'
cartFooter.style.display='block'
totalAmount.textContent=totalPrice.toFixed(2)+' €'}else{countBadge.style.display='none'
emptyState.style.display='block'
itemsContainer.style.display='none'
cartFooter.style.display='none'}}
window.checkoutCart=function(){if(tenantCart.length===0)return
fetch('/api/customer/order-product',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({items:tenantCart})}).then(r=>r.json()).then(res=>{if(res.success){tenantCart=[]
saveCart()
const offcanvasEl=document.getElementById('cartOffcanvas')
if(offcanvasEl){const bsOffcanvas=bootstrap.Offcanvas.getInstance(offcanvasEl)
if(bsOffcanvas)bsOffcanvas.hide()}
if(typeof Swal!=='undefined'){Swal.fire('Úspech','Vaša objednávka bola úspešne vytvorená!','success')}else{alert('Vaša objednávka bola úspešne vytvorená!')}}else{if(typeof Swal!=='undefined'){Swal.fire('Chyba',res.message||'Nepodarilo sa vytvoriť objednávku.','error')}else{alert(res.message||'Nepodarilo sa vytvoriť objednávku.')}}}).catch(err=>{console.error(err)
if(typeof Swal!=='undefined'){Swal.fire('Chyba','Chyba pri spracovaní objednávky.','error')}else{alert('Chyba pri spracovaní objednávky.')}})}
window.addEventListener('lavdin:pageLoaded',()=>{loadCart()})
document.addEventListener('DOMContentLoaded',()=>{loadCart()})
document.addEventListener('click',function(e){const btn=e.target.closest('.add-to-cart-btn')
if(btn){e.preventDefault()
addToCart(btn.dataset.productId,btn.dataset.productName,btn.dataset.productPrice)}
const qtyBtn=e.target.closest('.cart-qty-btn')
if(qtyBtn){e.preventDefault()
updateCartQty(parseInt(qtyBtn.dataset.productId),parseInt(qtyBtn.dataset.delta))}
const removeBtn=e.target.closest('.cart-remove-btn')
if(removeBtn){e.preventDefault()
removeFromCart(parseInt(removeBtn.dataset.productId))}
const checkoutBtn=e.target.closest('.checkout-cart-btn')
if(checkoutBtn){e.preventDefault()
if(typeof window.checkoutCart==='function'){window.checkoutCart()}}})})();function initCompanyEventModal(){const sideCard=document.getElementById('EventSideCard');const showResBtn=document.getElementById('sideCardShowResBtn');const resForm=document.getElementById('sideCardResForm');const mainContent=document.getElementById('sideCardContent');const backBtn=document.getElementById('sideCardBackBtn');const submitBtn=document.getElementById('sideCardSubmitBtn');const successContent=document.getElementById('sideCardSuccess');setTimeout(()=>{sideCard?.classList.add('active');},1000);const closeBtn=document.getElementById('closeSideCardBtn');if(closeBtn&&!closeBtn.dataset.listenerAttached){closeBtn.dataset.listenerAttached='true';closeBtn.addEventListener('click',()=>{sideCard?.classList.remove('active');});}
if(showResBtn&&!showResBtn.dataset.listenerAttached){showResBtn.dataset.listenerAttached='true';showResBtn.addEventListener('click',()=>{mainContent.style.display='none';resForm.classList.add('active');});}
if(backBtn&&!backBtn.dataset.listenerAttached){backBtn.dataset.listenerAttached='true';backBtn.addEventListener('click',()=>{resForm.classList.remove('active');mainContent.style.display='block';});}
if(submitBtn&&!submitBtn.dataset.listenerAttached){submitBtn.dataset.listenerAttached='true';submitBtn.addEventListener('click',()=>{const nameEl=document.getElementById('s_res_name');const emailEl=document.getElementById('s_res_email');const notesEl=document.getElementById('s_res_notes');const name=nameEl?nameEl.value.trim():'';const email=emailEl?emailEl.value.trim():'';const notes=notesEl?notesEl.value.trim():'';const isLoggedIn=submitBtn.dataset.loggedIn==='true';if(!isLoggedIn&&(!name||!email))return alert('Vyplňte prosím meno a email.');submitBtn.disabled=true;fetch('/api/reservation/reserve-event',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':(document.querySelector('meta[name="csrf-token"]')?.content||'')},body:JSON.stringify({event_id:parseInt(submitBtn.dataset.eventId),company_id:parseInt(submitBtn.dataset.companyId),name,email,notes,csrf_token:(document.querySelector('meta[name="csrf-token"]')?.content||'')})}).then(r=>r.json()).then(d=>{if(d.success){resForm.classList.remove('active');successContent.classList.add('active');}else{alert(d.error||'Nastala chyba.');submitBtn.disabled=false;}}).catch(()=>{alert('Chyba spojenia.');submitBtn.disabled=false;});});}
const sideCardCloseSuccessBtn=document.getElementById('sideCardCloseSuccessBtn');if(sideCardCloseSuccessBtn&&!sideCardCloseSuccessBtn.dataset.listenerAttached){sideCardCloseSuccessBtn.dataset.listenerAttached='true';sideCardCloseSuccessBtn.addEventListener('click',()=>{sideCard?.classList.remove('active');});}}
if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',initCompanyEventModal);}else{initCompanyEventModal();}
window.addEventListener('lavdin:pageLoaded',initCompanyEventModal);;