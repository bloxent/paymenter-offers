# Writes lang/<l>/w.php of Offers out of one table, so that no language is ever short of a word.
import os
L = ('en', 'ar', 'de', 'es', 'fr', 'ru', 'zh')
W = {
'more_for_you': ('More for your money', 'المزيد مقابل ما تدفعه', 'Mehr für dein Geld', 'Más por tu dinero', 'Plus pour ton argent', 'Больше за ваши деньги', '更划算的选择'),
'nearly_items': ('{1} One more item, and you get :title|[2,*] :count more items, and you get :title', '{1} أضف منتجاً واحداً بعد لتحصل على :title|{2} أضف منتجين بعد لتحصل على :title|[3,10] أضف :count منتجات بعد لتحصل على :title|[11,*] أضف :count منتجاً بعد لتحصل على :title', '{1} Noch ein Artikel, und du bekommst :title|[2,*] Noch :count Artikel, und du bekommst :title', '{1} Un artículo más y consigues :title|[2,*] :count artículos más y consigues :title', '{1} Encore un article et tu as :title|[2,*] Encore :count articles et tu as :title', '{1} Ещё один товар, и вы получите :title|[2,*] Добавьте ещё товаров (:count) и получите :title', '{1} 再加 1 件即可享受 :title|[2,*] 再加 :count 件即可享受 :title'),
'nearly_sum': (':sum more, and you get :title', 'بقي :sum لتحصل على :title', 'Noch :sum, und du bekommst :title', ':sum más y consigues :title', 'Encore :sum et tu as :title', 'Ещё :sum, и вы получите :title', '再加 :sum 即可享受 :title'),
'less': (':much less', 'أقل بـ :much', ':much weniger', ':much menos', ':much de moins', 'На :much меньше', '优惠 :much'),
'longer': (':name for longer, :percent% less', 'مدة أطول لـ :name وسعر أقل بنسبة :percent%', ':name für länger, :percent% weniger', ':name por más tiempo, :percent% menos', ':name plus longtemps, :percent% de moins', ':name на больший срок, на :percent% дешевле', ':name 更长时间，省 :percent%'),
'longer_about': (':price for :time', ':price لمدة :time', ':price für :time', ':price por :time', ':price pour :time', ':price за :time', ':price / :time'),
'bigger': (':name instead of :from', ':name بدلاً من :from', ':name statt :from', ':name en lugar de :from', ':name au lieu de :from', ':name вместо :from', '用 :name 代替 :from'),
'bigger_about': (':price more for each :time', 'زيادة :price عن كل :time', ':price mehr je :time', ':price más por :time', ':price de plus par :time', 'Доплата :price, период: :time', '每 :time 多付 :price'),
'change_it': ('Change it', 'بدّله', 'Wechseln', 'Cambiar', 'Changer', 'Заменить', '更换'),
'changed': ('Your cart is changed.', 'تم تعديل سلتك.', 'Dein Warenkorb ist geändert.', 'Tu carrito ha cambiado.', 'Ton panier a changé.', 'Корзина изменена.', '购物车已更新。'),
'not_changed': ('This is no longer possible.', 'لم يعد هذا ممكناً.', 'Das geht nicht mehr.', 'Esto ya no es posible.', 'Ce n’est plus possible.', 'Это больше невозможно.', '此操作已不可用。'),
'cal_soon': ('The first door opens on :day.', 'يُفتح الباب الأول في :day.', 'Die erste Tür öffnet sich am :day.', 'La primera puerta se abre el :day.', 'La première porte s’ouvre le :day.', 'Первая дверь откроется :day.', '第一扇门将于 :day 打开。'),
'cal_over': ('The last door has closed.', 'أُغلق الباب الأخير.', 'Die letzte Tür ist zu.', 'La última puerta se ha cerrado.', 'La dernière porte est fermée.', 'Последняя дверь закрылась.', '最后一扇门已关闭。'),
'cal_sign_in': ('Sign in to open the doors.', 'سجّل الدخول لتفتح الأبواب.', 'Melde dich an, um die Türen zu öffnen.', 'Inicia sesión para abrir las puertas.', 'Connecte-toi pour ouvrir les portes.', 'Войдите, чтобы открывать двери.', '登录后即可打开门。'),
'cal_early': ('This door opens on :day.', 'يُفتح هذا الباب في :day.', 'Diese Tür öffnet sich am :day.', 'Esta puerta se abre el :day.', 'Cette porte s’ouvre le :day.', 'Эта дверь откроется :day.', '这扇门将于 :day 打开。'),
'cal_late': ('This door was open only on :day.', 'كان هذا الباب مفتوحاً في :day فقط.', 'Diese Tür war nur am :day offen.', 'Esta puerta solo se abría el :day.', 'Cette porte n’était ouverte que le :day.', 'Эта дверь была открыта только :day.', '这扇门仅在 :day 开放。'),
'cal_not_you': ('These doors are not for your account.', 'هذه الأبواب ليست لحسابك.', 'Diese Türen sind nicht für dein Konto.', 'Estas puertas no son para tu cuenta.', 'Ces portes ne sont pas pour ton compte.', 'Эти двери не для вашего аккаунта.', '这些门不适用于你的账户。'),
'cal_empty': ('Others were faster, this one is empty now.', 'سبقك آخرون، هذا الباب فارغ الآن.', 'Andere waren schneller, diese Tür ist jetzt leer.', 'Otros fueron más rápidos, esta ya está vacía.', 'D’autres ont été plus rapides, elle est vide maintenant.', 'Другие успели раньше, здесь уже пусто.', '别人更快一步，这里已经空了。'),
'cal_gift_text': ('For you', 'لك', 'Für dich', 'Para ti', 'Pour toi', 'Для вас', '送给你'),
'cal_gift_credit': ('Credit for you', 'رصيد لك', 'Guthaben für dich', 'Saldo para ti', 'Du crédit pour toi', 'Деньги на ваш баланс', '送你余额'),
'cal_gift_none': ('Have a good day', 'نتمنى لك يوماً سعيداً', 'Hab einen schönen Tag', 'Que tengas un buen día', 'Passe une bonne journée', 'Хорошего дня', '祝你今天愉快'),
'cal_credit': (':amount is in your credit now.', 'أُضيف :amount إلى رصيدك.', ':amount ist jetzt in deinem Guthaben.', ':amount ya está en tu saldo.', ':amount est maintenant dans ton crédit.', ':amount теперь на вашем балансе.', ':amount 已加入你的余额。'),
'cal_use': ('Use it', 'استخدمه', 'Nutzen', 'Usarlo', 'L’utiliser', 'Использовать', '使用'),
'door_open': ('Opened', 'مفتوح', 'Offen', 'Abierta', 'Ouverte', 'Открыта', '已打开'),
'door_today': ('Today', 'اليوم', 'Heute', 'Hoy', 'Aujourd’hui', 'Сегодня', '今天'),
'door_later': ('Closed', 'مغلق', 'Zu', 'Cerrada', 'Fermée', 'Закрыта', '未开启'),
'door_past': ('You can still open it', 'ما زال بإمكانك فتحه', 'Geht noch auf', 'Aún se puede abrir', 'Encore possible', 'Ещё можно открыть', '仍可打开'),
'door_gone': ('Over', 'انتهى', 'Vorbei', 'Pasada', 'Passée', 'Прошла', '已结束'),
}
here = os.path.dirname(os.path.abspath(__file__)) + '/BloxentOffers/lang/'
bad = [k for k, s in W.items() if len(s) != 7 or any("'" in x for x in s)]
assert not bad, bad
for at, l in enumerate(L):
    open(here + l + '/w.php', 'w', encoding='utf8', newline='\n').write("<?php\n\nreturn [\n" + '\n'.join(f"    '{k}' => '{s[at]}'," for k, s in W.items()) + "\n];\n")
print(len(W), 'words')
