<style>
#whatsapp-chat-window.active {
    opacity: 1 !important;
    transform: translateY(0) !important;
    pointer-events: auto !important;
}

@media (max-width: 1024px) {
    #whatsapp-widget {
        bottom: 80px !important;
    }
}
</style>
<!-- WhatsApp Floating Widget -->
<div id="whatsapp-widget" class="fixed bottom-6 right-6 z-[200]">
    <!-- Chat Window -->
    <div id="whatsapp-chat-window" class="absolute bottom-20 right-0 w-[calc(100vw-2rem)] sm:w-80 max-w-[350px] bg-white rounded-2xl shadow-[0_20px_60px_rgba(0,0,0,0.15)] overflow-hidden transition-all duration-500 opacity-0 translate-y-10 pointer-events-none">
        <!-- Header -->
        <div class="bg-charcoal p-5 flex items-center gap-4 border-b border-white/5">
            <div class="relative">
                <div class="w-10 h-10 rounded-full bg-bronze/10 flex items-center justify-center p-0.5 border border-bronze/20">
                    <div class="w-full h-full rounded-full bg-charcoal flex items-center justify-center">
                        <svg class="w-5 h-5 fill-bronze" viewBox="0 0 24 24">
                            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/>
                        </svg>
                    </div>
                </div>
                <div class="absolute bottom-0 right-0 w-2.5 h-2.5 bg-green-500 border-2 border-charcoal rounded-full animate-pulse"></div>
            </div>
            <div class="flex-1">
                <h4 class="text-white text-[10px] font-bold uppercase tracking-widest">Customer Support</h4>
                <p class="text-bronze text-[7px] font-bold uppercase tracking-[0.2em] mt-0.5">Always Online</p>
            </div>
            <button id="close-whatsapp" class="text-white/20 hover:text-white transition-colors p-1">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
        
        <!-- Chat Body -->
        <div class="p-6 bg-[#F9F6F2] overflow-y-auto max-h-[300px]">
            <div class="flex flex-col gap-4">
                <div class="bg-white p-4 rounded-2xl rounded-tl-none shadow-sm border border-platinum-100 max-w-[90%]">
                    <p class="text-[11px] text-charcoal/80 leading-relaxed">
                        Hello! How can we help you today?
                    </p>
                    <span class="text-[8px] text-neutral-400 mt-2 block text-right font-mono"><?php echo date('H:i'); ?></span>
                </div>
            </div>
        </div>
        
        <!-- Action Area -->
        <div class="p-4 bg-white border-t border-platinum-100">
            <div class="relative flex items-center gap-2">
                <input type="text" id="whatsapp-message" placeholder="Type your message..." 
                    class="w-full bg-cream/50 border-none text-[11px] rounded-xl py-3 px-4 focus:ring-1 focus:ring-bronze/30 outline-none">
                <button id="send-whatsapp" class="w-10 h-10 bg-charcoal text-white rounded-xl flex items-center justify-center hover:bg-bronze transition-colors flex-shrink-0">
                    <i data-lucide="send" class="w-4 h-4"></i>
                </button>
            </div>
            <p class="text-center text-[7px] text-neutral-400 mt-3 uppercase tracking-widest">Typical response: <span class="text-charcoal font-bold">Immediate</span></p>
        </div>
    </div>

    <!-- Floating Button -->
    <button id="whatsapp-trigger" 
        data-phone="<?php echo preg_replace('/[^0-9]/', '', getSetting('whatsapp_number', '923000000000')); ?>"
        class="w-14 h-14 bg-green-600 hover:bg-green-700 rounded-full flex items-center justify-center shadow-2xl transition-all duration-300 hover:scale-110 active:scale-95 group relative">
        
        <svg class="w-7 h-7 fill-white group-hover:rotate-12 transition-transform" viewBox="0 0 24 24">
            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/>
        </svg>
    </button>
</div>
