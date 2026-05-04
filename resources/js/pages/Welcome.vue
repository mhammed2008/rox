<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ref, onMounted, computed } from 'vue';

const isScrolled = ref(false);
const mobileMenuOpen = ref(false);

const cars = ref([
    { id: 1, name: 'ROX - 01', largeName: 'R O X - 01', profileImage: '/assets/cars/car-select-images/ROX-01-gray.png', angledImage: '/assets/cars/active-car-images/ROX-01.png', wheel: '/assets/cars/wheels/wheel (1).png' },
    { id: 2, name: 'ROX ADAMAS', largeName: 'R O X   A D A M A S', profileImage: '/assets/cars/car-select-images/ROX-01-gray.png', angledImage: '/assets/cars/active-car-images/ROX-01.png', wheel: '/assets/cars/wheels/wheel (1).png' },
]);
const activeCarIndex = ref(0);
const transitionName = ref('slide-left');

// --- 3D Drift Animation Variables ---
// NOTE: Adjust these angles if your image sequence differs
const startAngle = 100;      // Starting angle (profile view)
const overshootAngle = -20; // Over-rotation during drift peak
const parkedAngle = 0;      // Final parked angle

const driftAngle = ref(parkedAngle); // Default to parked
const driftX = ref(0);
const driftScale = ref(1);
const driftBlur = ref(0);
interface SandParticle {
    id: number;
    x: number;
    y: number;
    vx: number;
    vy: number;
    size: number;
    opacity: number;
    life: number;
    rotation: number;
}

const sandParticles = ref<SandParticle[]>([]);
let animationFrameId: number | null = null;

const currentDriftImage = computed(() => {
    let normalizedAngle = Math.round(driftAngle.value / 20) * 20;
    normalizedAngle = ((normalizedAngle % 360) + 360) % 360;
    return `/assets/cars/active-car-images/all-car-angls/${normalizedAngle}.png`;
});

// Particle system math
const spawnSandParticle = (direction: number) => {
    sandParticles.value.push({
        id: Date.now() + Math.random(),
        x: 50 + (Math.random() - 0.5) * 40, 
        y: 85 + Math.random() * 15, 
        vx: direction * (Math.random() * 0.8 + 0.2), 
        vy: -(Math.random() * 0.5 + 0.2), 
        size: Math.random() * 60 + 40,
        opacity: Math.random() * 0.6 + 0.3,
        life: 1.0,
        rotation: Math.random() * 360
    });
};

const updateSandParticles = () => {
    for (let i = sandParticles.value.length - 1; i >= 0; i--) {
        const p = sandParticles.value[i];
        p.x += p.vx;
        p.y += p.vy;
        p.opacity -= 0.015;
        p.size += 1.5;
        p.rotation += 1;
        p.life -= 0.015;
        if (p.life <= 0 || p.opacity <= 0) {
            sandParticles.value.splice(i, 1);
        }
    }
};

// Transition Hooks
const beforeEnter = (el: any) => {
    const direction = transitionName.value === 'slide-left' ? 1 : -1;
    driftX.value = direction * 50; 
    driftAngle.value = startAngle; 
    driftScale.value = 0.85;
    driftBlur.value = 5; // Start with motion blur
    sandParticles.value = [];
    el.style.opacity = '0';
    el.style.transform = `translateX(${driftX.value}%) scale(${driftScale.value})`;
};

const enter = (el: any, done: () => void) => {
    el.style.opacity = '1';
    const direction = transitionName.value === 'slide-left' ? 1 : -1;
    
    let startTime: number | null = null;
    const duration = 1400; // Faster duration for snappier, smoother feel

    if (animationFrameId) cancelAnimationFrame(animationFrameId);

    const animate = (timestamp: number) => {
        if (!startTime) startTime = timestamp;
        const progress = Math.min((timestamp - startTime) / duration, 1);
        
        // Quintic easing (extremely smooth tail)
        const easeOut = 1 - Math.pow(1 - progress, 5);
        
        driftX.value = direction * 50 * (1 - easeOut);
        driftScale.value = 0.85 + (0.15 * easeOut); 
        
        // Fade out motion blur rapidly
        driftBlur.value = Math.max(0, 5 * (1 - progress * 2.5));

        // Slightly faster rotation at the start
        if (progress < 0.4) {
            const p = progress / 0.4; 
            const easeP = 1 - Math.pow(1 - p, 3); 
            driftAngle.value = startAngle + (overshootAngle - startAngle) * easeP;
        } else {
            const p = (progress - 0.4) / 0.6;
            const easeP = 1 - Math.pow(1 - p, 3);
            driftAngle.value = overshootAngle - (overshootAngle - parkedAngle) * easeP;
        }

        // Spawn Sand particles during the fast slide phase
        if (progress > 0.1 && progress < 0.5 && Math.random() > 0.3) {
            spawnSandParticle(direction);
        }
        
        updateSandParticles();
        el.style.transform = `translateX(${driftX.value}%) scale(${driftScale.value})`;

        if (progress < 1) {
            animationFrameId = requestAnimationFrame(animate);
        } else {
            const fadeOutSand = () => {
                if (sandParticles.value.length > 0) {
                    updateSandParticles();
                    animationFrameId = requestAnimationFrame(fadeOutSand);
                } else {
                    done();
                }
            };
            animationFrameId = requestAnimationFrame(fadeOutSand);
        }
    };
    
    animationFrameId = requestAnimationFrame(animate);
};

const leave = (el: any, done: () => void) => {
    const direction = transitionName.value === 'slide-left' ? -1 : 1;
    el.style.transition = 'all 0.6s cubic-bezier(0.4, 0, 0.2, 1)';
    el.style.transform = `translateX(${direction * 50}%) scale(0.85)`;
    el.style.opacity = '0';
    setTimeout(done, 600);
};

const nextCar = () => {
    transitionName.value = 'slide-left';
    activeCarIndex.value = (activeCarIndex.value + 1) % cars.value.length;
};

const prevCar = () => {
    transitionName.value = 'slide-right';
    activeCarIndex.value = (activeCarIndex.value - 1 + cars.value.length) % cars.value.length;
};

const selectCar = (index: number) => {
    if (index > activeCarIndex.value) {
        transitionName.value = 'slide-left';
    } else if (index < activeCarIndex.value) {
        transitionName.value = 'slide-right';
    }
    activeCarIndex.value = index;
};

onMounted(() => {
    // Preload car angles 0 to 360 to avoid flickering
    for (let i = 0; i <= 360; i += 20) {
        const img = new Image();
        img.src = `/assets/cars/active-car-images/all-car-angls/${i}.png`;
    }

    window.addEventListener('scroll', () => {
        isScrolled.value = window.scrollY > 50;
    });

    // Intersection Observer for fade-in animations
    const observerOptions = {
        root: null,
        rootMargin: '0px',
        threshold: 0.1
    };

    const observer = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);

    const animatedElements = document.querySelectorAll('.scroll-animate');
    animatedElements.forEach(el => observer.observe(el));
});
</script>

<template>
    <Head title="ROX YEMEN - الوكيل الحصري لعلامة ROX في اليمن" />
    
    <div class="min-h-screen bg-[#F3F4EF] text-[#333333] font-naskh scroll-smooth selection:bg-[#D9B866] selection:text-black" dir="rtl">
        <!-- Navigation -->
        <nav :class="['fixed top-0 left-0 w-full z-50 h-[101px] flex items-center transition-all duration-300', isScrolled ? 'bg-white/80 backdrop-blur-md shadow-xl' : 'bg-transparent shadow-none']">
            <div class="w-full flex items-center justify-between px-[60px] max-w-[1440px] mx-auto">
                <!-- Nav Links -->
                <div class="hidden md:flex flex-row items-center gap-[9px]">
                    <a href="#hero" :class="['w-[102px] text-center text-[22px] font-bold leading-[24px] transition-colors', isScrolled ? 'text-[#333333] hover:text-[#D9B866]' : 'text-gray-200 hover:text-white']">
                        الرئيسيه
                    </a>
                    <a href="#models" :class="['w-[120px] text-center text-[22px] font-bold leading-[24px] transition-colors', isScrolled ? 'text-[#333333] hover:text-[#D9B866]' : 'text-gray-200 hover:text-white']">
                        الموديلات
                    </a>
                    <a href="#about" :class="['w-[95px] text-center text-[22px] font-bold leading-[24px] transition-colors', isScrolled ? 'text-[#333333] hover:text-[#D9B866]' : 'text-gray-200 hover:text-white']">
                        من نحن
                    </a>
                    <a href="#contact" :class="['w-[140px] text-center text-[22px] font-bold leading-[24px] transition-colors', isScrolled ? 'text-[#333333] hover:text-[#D9B866]' : 'text-gray-200 hover:text-white']">
                        تواصل معنا
                    </a>
                </div>
                
                <!-- Logo -->
                <a href="#hero" class="flex items-center">
                    <img src="/assets/logo.png" alt="ROX YEMEN" :class="['w-[163px] h-[29px] object-contain transition-all duration-300', !isScrolled && 'filter brightness-0 invert']" />
                </a>
                
                <!-- Mobile Menu Button -->
                <button :class="['md:hidden', isScrolled ? 'text-[#333333]' : 'text-white']" @click="mobileMenuOpen = !mobileMenuOpen">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path v-if="!mobileMenuOpen" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                        <path v-else stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
            
            <!-- Mobile Menu Dropdown -->
            <div v-show="mobileMenuOpen" class="md:hidden absolute top-[101px] left-0 right-0 bg-white shadow-lg border-t border-gray-100">
                <div class="flex flex-col px-6 py-4 space-y-4 font-bold text-lg text-[#333333]">
                    <a href="#hero" class="hover:text-[#D9B866]" @click="mobileMenuOpen = false">الرئيسيه</a>
                    <a href="#models" class="hover:text-[#D9B866]" @click="mobileMenuOpen = false">الموديلات</a>
                    <a href="#about" class="hover:text-[#D9B866]" @click="mobileMenuOpen = false">من نحن</a>
                    <a href="#contact" class="hover:text-[#D9B866]" @click="mobileMenuOpen = false">تواصل معنا</a>
                </div>
            </div>
        </nav>

        <!-- Hero Section -->
        <section id="hero" class="relative h-[873px] w-full flex items-center justify-center overflow-hidden bg-black">
            <video
                src="/assets/hero-video.mp4"
                autoplay
                loop
                muted
                playsinline
                class="absolute inset-0 w-full h-full object-cover opacity-70 scale-105 transform origin-center animate-ambient-zoom"
            ></video>
            
            <!-- Overlay Gradient -->
            <div class="absolute inset-0 bg-gradient-to-t from-black via-transparent to-black/50"></div>
            
            <div class="relative z-10 text-center text-white px-4 flex flex-col items-center pt-[101px]">
                <!-- Boxed Title -->
                <div class="border border-[#D9B866] rounded-[5px] w-[397px] h-[97px] flex items-center justify-center mb-[24px] animate-fade-in-up">
                    <h1 class="text-3xl md:text-5xl font-semibold text-white leading-tight">
                        استعد للمستقبل
                    </h1>
                </div>
                
                <!-- Subtext -->
                <p class="text-xl md:text-2xl font-medium text-white max-w-[714px] leading-relaxed animate-fade-in-up animation-delay-300">
                    الوكيل الحصري والوحيد لعلامة ROX في اليمن.
                </p>
            </div>
        </section>

        <!-- Models Section (Cars Slider) -->
        <section id="models" class="relative w-full h-[1024px] bg-[#F3F4EF] flex flex-col items-center overflow-hidden">
            <!-- Header Titles -->
            <div class="absolute top-[80px] w-full flex justify-center gap-[211px] px-4" dir="ltr">
                <h2 @click="selectCar(1)" :class="['text-[20px] font-bold leading-[24px] cursor-pointer transition-colors', activeCarIndex === 1 ? 'text-[#D9B866]' : 'text-[#000000] hover:text-[#D9B866]']">ROX ADAMAS</h2>
                <h2 @click="selectCar(0)" :class="['text-[20px] font-bold leading-[24px] cursor-pointer transition-colors', activeCarIndex === 0 ? 'text-[#D9B866]' : 'text-[#000000] hover:text-[#D9B866]']">ROX - 01</h2>
            </div>
            
            <!-- Large Dynamic Car Name Text -->
            <div class="absolute top-[254px] w-full text-center pointer-events-none z-0">
                <transition name="fade" mode="out-in">
                    <h1 :key="cars[activeCarIndex].largeName" class="text-2xl md:text-3xl font-bold text-[#000000] tracking-[0.2em] font-naskh">{{ cars[activeCarIndex].largeName }}</h1>
                </transition>
            </div>

            <!-- Main Car Slider -->
            <div class="absolute top-[254px] w-full max-w-[1440px] flex justify-between items-center px-[100px] md:px-[160px] z-10" dir="ltr">
                <!-- Left Arrow -->
                <button @click="prevCar" class="w-[53px] h-[52px] bg-[#666666] flex items-center justify-center hover:bg-[#000000] transition-colors cursor-pointer shrink-0">
                    <svg class="w-8 h-8 text-white transform rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                </button>

                <!-- Main Media -->
                <div class="w-full max-w-[610px] flex items-center justify-center relative overflow-hidden group min-h-[350px]">
                    <transition 
                        @before-enter="beforeEnter"
                        @enter="enter"
                        @leave="leave"
                        :css="false"
                        mode="out-in"
                    >
                        <template v-if="cars[activeCarIndex].video">
                            <video :key="`vid-${activeCarIndex}`" :src="cars[activeCarIndex].video" autoplay loop muted playsinline class="w-full h-auto object-contain drop-shadow-2xl"></video>
                        </template>
                        <template v-else>
                            <div :key="`car-${activeCarIndex}`" class="relative w-full flex items-end justify-center h-full">
                                <!-- Sand Particles Layer -->
                                <div class="absolute inset-0 z-0 pointer-events-none overflow-visible">
                                    <div v-for="p in sandParticles" :key="p.id"
                                         class="absolute rounded-full pointer-events-none blur-md"
                                         :style="{
                                             left: `${p.x}%`,
                                             top: `${p.y}%`,
                                             width: `${p.size}px`,
                                             height: `${p.size}px`,
                                             opacity: p.opacity,
                                             transform: `translate(-50%, -50%) rotate(${p.rotation}deg)`,
                                             background: 'radial-gradient(circle, rgba(217,184,102,0.6) 0%, rgba(180,140,80,0.3) 40%, rgba(0,0,0,0) 70%)'
                                         }">
                                    </div>
                                </div>

                                <!-- 3D Drift Car Image -->
                                <div class="relative z-10 w-full flex justify-center" :style="{ filter: `blur(${driftBlur}px)` }">
                                    <img :src="currentDriftImage" class="w-[105%] h-auto drop-shadow-2xl" alt="ROX Car" />
                                </div>
                            </div>
                        </template>
                    </transition>
                </div>

                <!-- Right Arrow -->
                <button @click="nextCar" class="w-[53px] h-[52px] bg-[#666666] flex items-center justify-center hover:bg-[#000000] transition-colors cursor-pointer shrink-0">
                    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                </button>
            </div>

            <!-- Discover More Text -->
            <div class="absolute top-[644px] w-full text-center z-20">
                <a href="#" class="text-[22px] font-bold text-[#000000] leading-[24px] hover:text-[#D9B866] transition-colors inline-block pb-1 border-b-2 border-transparent hover:border-[#D9B866]">اكتشف المزيد</a>
            </div>

            <!-- Thumbnails -->
            <div class="absolute top-[761px] w-full flex justify-center gap-[32px] px-4 z-20 flex-wrap" dir="ltr">
                <div v-for="(car, index) in cars" :key="index"
                     @click="selectCar(index)"
                     :class="['w-[237px] h-[125px] bg-[#FFFFFF] rounded-[2px] flex items-center justify-center cursor-pointer transition-all duration-300 relative', activeCarIndex === index ? 'shadow-lg border-2 border-[#000000]' : 'opacity-70 hover:opacity-100 border border-transparent']">
                    <!-- Thumbnail image positioned slightly outside the box as in CSS (top: -33px etc) -->
                    <img :src="car.profileImage" class="absolute w-[240px] h-[180px] object-contain transform scale-x-[-1]" style="top: -27px; left: -1px;" alt="Car Thumbnail" />
                </div>
            </div>
        </section>

        <!-- About ROX YEMEN -->
        <section id="about" class="relative w-full h-[882px] bg-[#F3F4EF] flex flex-row items-center justify-between overflow-hidden" dir="ltr">
            <!-- Left: Image -->
            <div class="flex-1 h-full flex items-center pl-[10px] scroll-animate">
                <img src="/assets/cars/car-select-images/home_5.jpg" class="w-[786px] h-[629px] object-cover" alt="ROX YEMEN Cars" />
            </div>

            <!-- Right: Black Box -->
            <div class="w-[647px] h-[882px] bg-[#000000] flex flex-col pt-[202px] items-center relative shrink-0 scroll-animate delay-200">
                <h2 class="text-2xl md:text-3xl font-bold text-[#D9B866] w-[317px] text-center">ROX YEMEN</h2>
                <p class="w-[441px] text-lg md:text-xl font-semibold text-[#FFFFFF] leading-loose text-right mt-[24px] font-naskh" dir="rtl">
                    الوكيل الحصري والوحيد لعلامة ROX في اليمن. نسخر خبرتنا العريقة في عالم المحركات لنقدم لكم قمة الهندسة الصينية؛ حيث تجتمع الفخامة المطلقة بالأداء الجبار على كافة الطرقات. مهمتنا ليست مجرد بيع السيارات، بل قيادة مستقبل التنقل الذكي في قلب اليمن."
                </p>
            </div>
        </section>

        <!-- ROX LIFE -->
        <section id="rox-life" class="relative w-full h-[1022px] bg-[#FFFFFF] overflow-hidden" dir="ltr">
            <!-- Center Container -->
            <div class="w-[1440px] max-w-full mx-auto relative h-full">
                <!-- Titles -->
                <div class="absolute top-[96px] w-full flex justify-center items-center gap-[19px]">
                    <h2 class="text-2xl md:text-3xl font-semibold text-[#000000] font-naskh" dir="rtl">الحياة مع ROX</h2>
                    <h2 class="text-2xl md:text-3xl font-semibold text-[#000000]">ROX LIFE</h2>
                </div>

                <!-- Main Left Image -->
                <div class="absolute left-[264px] top-[252px] w-[728px] h-[486px] group cursor-pointer overflow-hidden">
                    <img src="/assets/7d9fd892a409b362dc965a3aece1d56ababffe34.jpg" alt="Off-road ROX" class="w-full h-full object-cover" />
                    <!-- Gradient overlay & Text -->
                    <div class="absolute bottom-0 left-0 w-full h-[83px] bg-gradient-to-t from-black/80 to-transparent flex items-center justify-center">
                        <span class="text-[28px] font-bold text-[#FFFFFF] leading-[24px] font-naskh pt-[10px]" dir="rtl">تحكّم في الكثبان بكل ثقة</span>
                    </div>
                </div>

                <!-- Right Side Image -->
                <div class="absolute left-[1095px] top-[263px] w-[532px] h-[448px] overflow-hidden">
                    <img src="/assets/image copy.png" alt="City ROX" class="w-full h-full object-cover opacity-80 hover:opacity-100 transition-opacity cursor-pointer" />
                </div>

                <!-- Description Text -->
                <div class="absolute left-[279px] top-[780px] w-[698px]">
                    <p class="text-[16px] font-medium text-[#333333] leading-[34px] text-center font-naskh" dir="rtl">
                        معدات ROX الحرفية الحصرية المصممة لجميع التضاريس. التجربة الأمثل، مصممة خصيصًا للرحلات. حماية لا مثيل لها ترافق كل استكشاف للطبيعة البرية. الدفء والطمأنينة يرافقان كل خطوة على الدرب المجهول
                    </p>
                </div>

                <!-- Dots Indicator -->
                <div class="absolute left-[580px] top-[865px] flex gap-[17px]">
                    <div class="w-[23px] h-[23px] bg-[#333333] rounded-full cursor-pointer"></div>
                    <div class="w-[23px] h-[23px] bg-[#333333] rounded-full cursor-pointer opacity-50 hover:opacity-100"></div>
                    <div class="w-[23px] h-[23px] bg-[#333333] rounded-full cursor-pointer opacity-50 hover:opacity-100"></div>
                    <div class="w-[23px] h-[23px] bg-[#333333] rounded-full cursor-pointer opacity-50 hover:opacity-100"></div>
                </div>
            </div>
        </section>

        <!-- In ROX Philosophy -->
        <section class="relative w-full bg-[#000000] flex justify-center py-20" dir="ltr">
            <!-- Frame 220 Container -->
            <div class="w-[1439px] max-w-full relative h-[1004px] mx-auto">
                
                <!-- Top Half: Text Macan -->
                <div class="absolute left-0 top-0 w-full h-[529px] rounded-[25px] flex flex-col justify-center items-center px-[70px] gap-[30px] bg-fixed-parallax overflow-hidden scroll-animate" style="background-image: url('/assets/eead2a674e66fefc506676598e1d719f6cc5f075.jpg');">
                    <div class="absolute inset-0 bg-black/60 z-0"></div>
                    <div class="relative z-10 w-[1366px] max-w-full flex flex-col gap-[30px] text-right" dir="rtl">
                        <h2 class="text-2xl md:text-2xl font-bold text-[#D9B866] font-naskh">في ROX.</h2>
                        <p class="text-xl md:text-2xl font-medium text-[#FFFFFF] leading-relaxed font-naskh">
                            نؤمن أن الطريق ليس مجرد مسافة، بل هو مساحة لاكتشاف الذات. نحن لسنا مجرد شركة سيارات طاقة جديدة (NEV)؛ نحن رفقاء في كل مغامره مهمتنا هي خلق تجربه السفر المثالية لأولئك الذين يحلمون باستكشاف العالم بحرية أكبر وراحة لا تضاهى. فلسفتنا تقوم على الشغف لاستكشاف المجهول، والمسؤولية تجاه كل تفصيل يمنحك الأمان والثبات.
                        </p>
                    </div>
                </div>

                <!-- Bottom Half: Frame 200 -->
                <div class="absolute left-0 top-[529px] w-full h-[475px] overflow-hidden scroll-animate delay-200">
                    <img src="/assets/7d9fd892a409b362dc965a3aece1d56ababffe34.jpg" alt="Off-road ROX" class="w-full h-full object-cover object-center" />
                </div>
            </div>
        </section>

        <!-- After Sales Services -->
        <section class="w-full bg-[#F3F4EF] flex justify-center py-[100px]" dir="ltr">
            <div class="w-[1427px] max-w-full relative h-[628px] mx-auto overflow-hidden">
                <!-- Title -->
                <h2 class="absolute top-[96px] w-full text-center text-2xl md:text-3xl font-medium text-[#000000] font-naskh" dir="rtl">خدمات مابعد البيع</h2>

                <!-- Cards Container -->
                <div class="absolute top-[240px] w-full flex justify-center gap-[62px]">
                    
                    <!-- Card 1 (Left on screen) - Warranty -->
                    <div class="w-[444px] h-[388px] bg-[#000000] rounded-[5px] relative flex flex-col items-center pt-[48px] px-[36px] overflow-hidden group hover:-translate-y-2 transition-transform duration-300 scroll-animate">
                        <span class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 text-[280px] font-bold text-[#D9D9D9] opacity-[0.15] pointer-events-none select-none z-0 transition-opacity group-hover:opacity-[0.25]">R</span>
                        <div class="relative z-10 flex flex-col items-center w-full">
                            <svg width="79" height="79" viewBox="0 0 24 24" fill="none" stroke="#D9B866" stroke-width="1" stroke-linecap="round" stroke-linejoin="round" class="mb-[20px]">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                <path d="M12 8v4l3 3"></path>
                            </svg>
                            <h3 class="text-[28px] font-bold text-[#D9B866] leading-[54px] font-naskh text-center mb-[16px]" dir="rtl">خدمه ضمان السيارات</h3>
                            <p class="text-[20px] font-bold text-[#FFFFFF] leading-[54px] font-naskh text-center w-[364px]" dir="rtl">خدمة تهدف إلى الحفاظ على السيارة في حالة جيدة<br/>وآمنة من خلال الفحص الدوري</p>
                        </div>
                    </div>

                    <!-- Card 2 (Center) - Maintenance -->
                    <div class="w-[444px] h-[388px] bg-[#FFFFFF] rounded-[5px] relative flex flex-col items-center pt-[48px] px-[36px] overflow-hidden group shadow-sm border border-gray-100 hover:-translate-y-2 transition-transform duration-300 scroll-animate delay-200">
                        <span class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 text-[280px] font-bold text-[#D9D9D9] opacity-[0.15] pointer-events-none select-none z-0 transition-opacity group-hover:opacity-[0.25]">O</span>
                        <div class="relative z-10 flex flex-col items-center w-full">
                            <svg width="79" height="79" viewBox="0 0 24 24" fill="none" stroke="#D9B866" stroke-width="1" stroke-linecap="round" stroke-linejoin="round" class="mb-[20px]">
                                <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path>
                            </svg>
                            <h3 class="text-[28px] font-bold text-[#D9B866] leading-[54px] font-naskh text-center mb-[16px]" dir="rtl">خدمه صيانه السيارات</h3>
                            <p class="text-[20px] font-bold text-[#333333] leading-[54px] font-naskh text-center w-[371px]" dir="rtl">خدمة تهدف إلى الحفاظ على السيارة في حالة جيدة<br/>وآمنة من خلال الفحص الدوري</p>
                        </div>
                    </div>

                    <!-- Card 3 (Right on screen) - Parts -->
                    <div class="w-[444px] h-[388px] bg-[#000000] rounded-[5px] relative flex flex-col items-center pt-[48px] px-[36px] overflow-hidden group hover:-translate-y-2 transition-transform duration-300 scroll-animate delay-400">
                        <span class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 text-[280px] font-bold text-[#D9D9D9] opacity-[0.15] pointer-events-none select-none z-0 transition-opacity group-hover:opacity-[0.25]">X</span>
                        <div class="relative z-10 flex flex-col items-center w-full">
                            <svg width="79" height="79" viewBox="0 0 24 24" fill="none" stroke="#D9B866" stroke-width="1" stroke-linecap="round" stroke-linejoin="round" class="mb-[20px]">
                                <circle cx="12" cy="12" r="3"></circle>
                                <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                            </svg>
                            <h3 class="text-[28px] font-bold text-[#D9B866] leading-[54px] font-naskh text-center mb-[16px]" dir="rtl">بيع قطع غيار السيارات</h3>
                            <p class="text-[20px] font-bold text-[#FFFFFF] leading-[54px] font-naskh text-center w-[371px]" dir="rtl">خدمة تهدف إلى الحفاظ على السيارة في حالة جيدة<br/>وآمنة من خلال الفحص الدوري</p>
                        </div>
                    </div>

                </div>
            </div>
        </section>

        <!-- Map Section -->
        <section class="w-full bg-[#FFFFFF] flex flex-col items-center py-[100px] relative">
            <h2 class="text-2xl md:text-3xl font-medium text-[#000000] font-naskh mb-[90px]" dir="rtl">موقعنا علئ الخريطه</h2>
            
            <div class="w-[1361px] max-w-full h-[516px] border-[2px] border-[#D9B866] bg-gray-200 relative overflow-hidden group">
                <img src="/assets/image.png" alt="Map" class="w-full h-full object-cover grayscale hover:grayscale-0 transition-all duration-500" />
            </div>
        </section>

        <!-- Footer -->
        <footer class="w-full bg-[#000000] flex justify-center py-[80px]">
            <div class="w-[1438px] max-w-full relative h-[385px] mx-auto text-right text-white font-naskh flex" dir="rtl">
                
                <!-- Right Column (Logo) -->
                <div class="absolute right-[91px] top-[154px] w-[241px] h-[117px]">
                    <img src="/assets/logo.png" alt="Crown Autos" class="w-full h-full object-contain filter invert brightness-0" />
                </div>

                <!-- Middle Column (Address) -->
                <div class="absolute right-[460px] top-[121px]">
                    <h3 class="text-xl font-bold text-[#FFFFFF] leading-loose">العنوان</h3>
                    <p class="text-lg font-bold text-[#FFFFFF] leading-loose mt-[10px] whitespace-nowrap">صنعاء : شارع الاربعين قرب سوبر ماركت خير زمان</p>
                    <p class="text-lg font-bold text-[#FFFFFF] leading-loose mt-[15px] whitespace-nowrap">عدن : شارع الخمسين امام مخازن النهدي</p>
                </div>

                <!-- Left Column (Contact & Social) -->
                <div class="absolute right-[1030px] top-[121px] flex flex-col items-center">
                    <h3 class="text-xl font-semibold text-[#FFFFFF] leading-loose text-center whitespace-nowrap">تواصل معنا مباشره عبر واتساب</h3>
                    <p class="text-lg font-semibold text-[#FFFFFF] leading-loose text-center mt-[7px]">777-777-777</p>
                    <h3 class="text-xl font-bold text-[#FFFFFF] leading-loose text-center mt-[15px] whitespace-nowrap">تابعنا على مواقع التواصل الاجتماعي</h3>
                    
                    <div class="flex gap-[35px] mt-[10px] justify-center mr-[-20px]">
                        <a href="#" class="w-[32px] h-[32px] border-[2px] border-white flex items-center justify-center hover:bg-white hover:text-black transition-colors rounded-sm">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"></path></svg>
                        </a>
                        <a href="#" class="w-[32px] h-[32px] border-[2px] border-white flex items-center justify-center hover:bg-white hover:text-black transition-colors rounded-sm">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 4s-.7 2.1-2 3.4c1.6 10-9.4 17.3-18 11.6 2.2.1 4.4-.6 6-2C3 15.5.5 9.6 3 5c2.2 2.6 5.6 4.1 9 4-.9-4.2 4-6.6 7-3.8 1.1 0 3-1.2 3-1.2z"></path></svg>
                        </a>
                        <a href="#" class="w-[32px] h-[32px] border-[2px] border-white flex items-center justify-center hover:bg-white hover:text-black transition-colors rounded-sm">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line></svg>
                        </a>
                    </div>
                </div>

            </div>
        </footer>


    </div>
</template>

<style>
@import url('https://fonts.googleapis.com/css2?family=Noto+Naskh+Arabic:wght@400;500;600;700&display=swap');

.font-naskh {
    font-family: 'Noto Naskh Arabic', sans-serif;
}

.dir-ltr {
    direction: ltr;
}

/* Custom Animations */
@keyframes fade-in-up {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes slow-zoom {
    from {
        transform: scale(1);
    }
    to {
        transform: scale(1.1);
    }
}

.animate-fade-in-up {
    animation: fade-in-up 1s ease-out forwards;
}

.animation-delay-300 {
    animation-delay: 300ms;
}

.animation-delay-600 {
    animation-delay: 600ms;
}


/* Scroll Animations */
.scroll-animate {
    opacity: 0;
    transform: translateY(30px);
    transition: all 0.8s ease-out;
}

.scroll-animate.is-visible {
    opacity: 1;
    transform: translateY(0);
}

.delay-200 { transition-delay: 200ms; }
.delay-400 { transition-delay: 400ms; }

/* Parallax Utilities */
.bg-fixed-parallax {
    background-attachment: fixed;
    background-position: center;
    background-repeat: no-repeat;
    background-size: cover;
}

/* Fade Transition for Text */
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.5s ease;
}
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}
</style>
