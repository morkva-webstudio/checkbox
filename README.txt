=== morkva Checkbox Integration ===
Contributors: bandido, dpmine
Tags: checkbox, prro, fiscal receipt, ukraine, woocommerce receipt
Requires at least: 5.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 3.3.2
License: GPLv2
License URI: http://www.gnu.org/licenses/gpl-2.0.html
WooCommerce tested up to: 11.3

Fiscal receipts from WooCommerce orders through Checkbox (PRRO): automatic or in one click, with shift control and test mode.

== Description ==

The plugin connects your WooCommerce store to Checkbox, a Ukrainian PRRO (software cash register) service. A receipt is created when the order gets the status you choose, or when you press a button on the order page.

You need a [Checkbox](https://my.checkbox.ua/auth/registration?partner_ref=KMdBNlXSMp) account to use the plugin.

[&raquo; Pro version](https://morkva.co.ua/shop/woocommerce-checkbox-pro/?utm_source=wporg&utm_medium=referral&utm_campaign=readme)

= 👉 Why stores choose it =

* Receipts without manual work. For each payment method you choose whether receipts are created automatically and at which order statuses.
* The shift opens on its own before the first receipt. If it has been open for more than 24 hours, the plugin opens a new one and creates the receipt.
* Receipts around midnight are not lost. Automatic receipts between 23:30 and 00:05 are created after 00:05, when the new day has started.
* Payment details on the receipt. With [morkva Plata by Mono](https://wordpress.org/plugins/mrkv-monobank-extended/) and [morkva LiqPay](https://wordpress.org/plugins/mrkv-liqpay-extended/) the receipt gets the card mask, payment system, authorization code, RRN and fee.
* If Checkbox rejects a receipt, the reason is written in the order notes.
* Test mode with its own cashier and cash register details.
* Works with High-Performance Order Storage (HPOS).
* Support in Ukrainian from the developers of the plugin.

= 🛒 What the store gets =

* Create a receipt from the order page, open it, or link a receipt you created elsewhere to the order.
* The receipt number in the orders list.
* Shift status in the plugin settings, with buttons to open and close the shift.
* Cash or cashless, and the payment name on the receipt, for each payment method.
* Discounts and coupons, with your own discount name on the receipt.
* The buyer's email, so that Checkbox sends them the receipt.
* The product barcode.
* An option to leave out items with a zero price.
* Your own text at the bottom of the receipt: website title, order number and date, payment date, Nova Poshta tracking number.
* A log with the cash register key and the access token masked.

= ⭐ Free or Pro =

The free version works with one cash register and creates sale receipts.

Pro adds:

* several cash registers, with a separate one for each payment method;
* a receipt queue through WP-Cron or a server cron;
* prepayment and postpaid receipts with morkva Plata by Mono Pro and morkva LiqPay Pro;
* delivery on the receipt;
* UKTZED codes, a product code of your choice, the product name from an attribute, and the buyer's phone number;
* a separate tax code for a product;
* PDF receipts, bulk printing and bulk deletion;
* an email when a receipt was not created;
* priority support by email, chat and Telegram.

[&raquo; Pro version](https://morkva.co.ua/shop/woocommerce-checkbox-pro/?utm_source=wporg&utm_medium=referral&utm_campaign=readme)

= 👉 How to connect Checkbox =

1. Create a cash register and a cashier in the [Checkbox cabinet](https://my.checkbox.ua/).
2. In the plugin settings, enter the cashier's login and password and the cash register licence key.
3. Enter the tax code from the [tax rates page](https://my.checkbox.ua/dashboard/taxrates) of the cabinet.
4. For each payment method, choose the payment form and the order statuses at which a receipt is created.
5. Turn on opening the shift when a receipt is created.
6. Set up automatic closing of the shift in the Checkbox cabinet: the plugin does not close it on a schedule.

More in the [documentation](https://docs.morkva.co.ua/).

= 🛠️ For developers =

* `mrkv_checkbox_create_receipt_args` changes the receipt data before it is sent.
* `mrkv_checkbox_restrict_start_time` and `mrkv_checkbox_restrict_end_time` change the night pause (23:30 to 00:05 by default).
* `mrkv_checkbox_shift_open_timeout` sets how many seconds to wait for the shift to open (30 by default).

Need help or a feature? support@morkva.co.ua

== Frequently Asked Questions ==

= A receipt is not created: "validation error" =

Checkbox rejected the receipt data. The field and the reason are in the order notes. Most often it is the tax code, the buyer's email or an item with a zero price. Correct it and press "Create Receipt" in the order.

= Will the buyer get the receipt by email? =

Yes, if you turn on the email option in the advanced settings: Checkbox sends the receipt. SMS messages are set up in the Checkbox cabinet.

= Why are there no card details, RRN or authorization code on the receipt? =

These details come from the morkva Plata by Mono and morkva LiqPay plugins. With other payment plugins the receipt shows only the payment name.

= Does the plugin close the shift? =

Not on a schedule: set up automatic closing in the Checkbox cabinet. The plugin closes the shift when you press the button in the settings, when you deactivate the plugin, and when the shift has been open for more than 24 hours (it then opens a new one at once).

= How do I test the plugin without real receipts? =

Checkbox gives you a test cashier and a test cash register. Enter their details in the test mode settings.

= Does the plugin create return receipts? =

No. "Remove receipt" only unlinks the receipt from the order; it stays in Checkbox. Make returns in the Checkbox cabinet.

= My store has two languages. Which product name goes on the receipt? =

The name saved in the order, in the language the buyer ordered in. In Pro the name can come from a product attribute.

== Screenshots ==

1. A created receipt on the order page: number, link and actions.
2. Creating a receipt from the order page.
3. Receipt numbers in the orders list.
4. Shift status, cashier and cash register settings.
5. Automatic receipts by payment method and order status.
6. What goes on the receipt: barcode, zero-price items, your own text and the discount name.

== Changelog ==

= 3.3.2 =
* [fix] виправили помилку 401 при створенні чека після заміни ключа касира
* [fix] виправили кнопку відкриття і закриття зміни в тестовому режимі після помилки 401
* [fix] виправили статус зміни в тестовому режимі
* [fix] форма оплати «готівка» за замовчуванням лише для оплати при отриманні
* [ui] скоротили номер чека у списку замовлень

= 3.3.1 =
* [new] оновили роботу з копійками
* [new] додали попередження, якщо в WooCommerce увімкнене заокруглення цін
* [new] додали дефолтну назву нової каси
* [new] додали повідомлення про «Тестовий режим»
* [new] для cod дефолтне значення змінили на CASH
* [new] оновили UI/UX

= 3.3.0 =
* [new] додали перевірдкриття зміни якщо вона відкрита понад 24 годин
* [dev] переробили логування причин відмови Checkbox у нотатках замовлення 
* [fix] виправили врахування копійок

= 3.2.3 =
* [dev] підняли мінімальну версію PHP до 7.4

= 3.2.2 =
* [dev] перевірили сумісність з WordPress 7.2

= 3.2.1 =
* [new] додали виключення скасованого замовлення з відкладеного створення
* [fix] виправили обробку помилок створення чеків 

= 3.2.0 =
* [new] додали ключ безпеки запитів

= 3.1.14 =
* [new] оптимізували збереження даних налаштувань 

= 3.1.13 =
* [new] змінили функцію інтервалу часу відкладеного створення чеку
* [new] додали повторну перевірку відкритої зміни, після запиту

= 3.1.12 =
* [new] додали перевірку формату email 
* [fix] виправили токен, ключ каси і пароль касира у журналі WooCommerce 
* [fix] виправили помилку Undefined variable $type
* [fix] виправили передачу штрихкода товару
* [fix] виправили запис логу 

= 3.1.11 =
* [new] змінили метод заокруглення кількості 

= 3.1.10 =
* [fix] переробили посилання на лог
* [fix] додали до логу запис номеру замовлення

= 3.1.9 =
* [fix] виправили збереження даних

= 3.1.8 =
* [fix] замінили функцію array_first

= 3.1.7 =
* [new] оптимізували налаштування

= 3.1.6 =
* [fix] виправили вивід назв кас у замовленнях

= 3.1.5 =
* [fix] виправили запит email у чеку

= 3.1.4 =
* [new] виправили відправку update полів

= 3.1.3 =
* [new] додали вивід email у чеку

= 3.1.2 =
* [new] додали отримання актуального статусу зміни на сторінці налаштувань
* [hotfix] виправили вивід відображення налаштувань оплати

= 3.1.1 =
* [hotfix] виправили помилку деактивації плагіна

= 3.1.0 =
* [new] додали відкладення створення при закритій зміні
* WP 7.0 - сумісний

= 3.0.3 =
* [fix] виправили тестовий режим

= 3.0.2 =
* [new] змінили вивід UI/UX платіжних методів morkva

= 3.0.1 =
* [fix] виправили дрібні помилки в UI/UX
* [new] додали функціонал автостворення при помилці: 400 Зміну відкрито понад 24 години тому

= 3.0.0 =
* [new] оновили UI

= 2.8.14 =
* [new] додали фільтр аргументів створення чеку mrkv_checkbox_create_receipt_args

= 2.8.13 =
* [new] додали підтримку "Національний кешбек"

= 2.8.12 =
* WP 6.9 - сумісний

= 2.8.11 =
* [fix] виправили правила очищення логу

= 2.8.10 =
* [fix] виправили очищення логу

= 2.8.9 =
* [fix] виправили заокруглення ціни товару

= 2.8.8 =
* [fix] виправили вивід логу

= 2.8.7 =
* [fix] виправили помилку решти

= 2.8.6 =
* WP 6.8 - сумісний
* WooCommerce 9.8 - сумісний

= 2.8.5 =
* [new] додали підтримку одного знаку після коми у сумах

= 2.8.4 =
* [fix] виправили uppercase label

= 2.8.3 =
* [fix] виправили label

= 2.8.2 =
* [fix] змінили налаштування засобів оплати

= 2.8.1 =
* [fix] виправили налаштування

= 2.8.0 =
* [new] додали підтримку нової форми чеків

= 2.7.1 =
* [fix] виправили оновлення замовлення

= 2.7.0 =
* [new] повернули налаштування назви оплати у чек

= 2.6.0 =
* [new] додали зміни згідно нових вимог до форми чеків від 01 січня 2025 року

= 2.5.4 =
* WP 6.7 - сумісний
* WooCommerce 9.4 - сумісний

= 2.5.3 =
* [hotfix] виправили створення чеку

= 2.5.2 =
* WP 6.6 - сумісний

= 2.5.1 =
* WooCommerce 8.8 - сумісний
* WP 6.5 - сумісний

= 2.5.0 =
* [new] додаємо параметри ЕПЗ до чеку (актуально лише для плагінів morkva LiqPay i morkva Plata by mono)

= 2.4.0 =
* [new] змінили назву плагіна
* [new] зробили неактивним використання класичного підпису
* [dev] додали генерацію UUID чека

= 2.3.2 =
* [hotfix] виправили дублювання контенту

= 2.3.1 =
* [fix] виправили сумісність HPOS 

= 2.3.0 =
* [new] додали підтримку High-Performance Order Storage (HPOS)

= 2.2.5 =
* [new] додали вивід запиту в історії замовлення

= 2.2.4 =
* [fixed] виправили помилку налаштувань

= 2.2.3 =
* [fixed] виправили вивід шорткодів у чеку

= 2.2.2 =
* [fixed] прибрали вивід запиту в замовленні 

= 2.2.1 =
* [new] незначні правки в плагіні
* WooCommerce 8.x tested
* WordPress 6.3 tested

= 2.2.0 =
* [new] додали поле label для більш точної назви підтипу оплати (наприклад для типу cashless можна задати більш точне визначення: Картка, Післяплата, тощо.)

= 2.1.3 =
* [new] додали перевірку ціни на нуль

= 2.1.2 =
* [fixed] прибрали виклик помилок api та post_id

= 2.1.1 =
* [fixed] додали перевірку поля правил

= 2.1.0 =
* [new] змінили алгоритм додавання знижки до чеку - тепер знижки додаютья індивідуально для кожної позиції в чеку
* [new] додали можливість зміни назви знижки в налаштуваннях

= 2.0.1 =
* [fixed] виправили помилку зі зміною

= 2.0.0 =
* УВАГА, якщо ви оновлюєте плагін з версії 1.х, перезбережіть налаштування.
* Повністю переробили функціонал та UX/UI плагіна, зробили його стабільним та простим в налаштуванні
* Додали окремий мета-бокс створення чека на сторінку редагування товару
* WooCommerce 7.6 tested
* WordPress 6.2 tested

= 1.2.0 =
* [fixed] видалили крон відкриття зміни
* [fixed] виправили можливість відключення автоматичного відкриття зміни

= 1.1.0 =
* [new] прибрали крон закриття зміни. Налаштовуйте автоматичне закриття зміни на стороні кабінету Чекбокс
* [dev] зміни в архітектурі плагіна
* [dev] перевірили сумісність з WordPress 6.1 WooCommerce 7.3

= 1.0.1 =
* [fixed] виправили алгоритм роботи з цінами товарів у замовленні

= 1.0.0 =
* [fixed] виправили алгоритм роботи зі знижками та купонами

= 0.9.0 =
* [fixed] виправили помилку з автоматичним відкриттям зміни на деяких сайтах
* [dev] перевірили сумістість з WooComerce 7.0

= 0.8.5 =
* перевірено сумісність з WordPress 6.0
* перевірено сумісність WooCommerce 6.7.0
* дрібні допрацювання плагіна

= 0.8.4 =
* видалено freemius

= 0.8.3 =
* перевірено сумісніть з WordPress 5.9
* змінили текстові пояснення в інтерфейсі
* прибрали не обов'язкове поле departament з запиту на створення чеку

= 0.8.2 =
* додано крон-завдання на відкриття зміни о 00:01 (Київ) за умови, якщо функція "автоматичне відкриття зміни" активна
* додано можливість друкування чеку по лінку в таблиці замовлення і в блоці повідомлень на сторінці редагування замовлення
* виправлено незначні баги

= 0.8.1 =
* до замовлення додано кастомне поле receipt_url, в яке буде записуватися лінк на чек після його створення
* вдосконалено обробку помилок і виключень
* виправлено незначні баги

= 0.8.0 =
* розширили правила формування чеків (тепер статус замовлення індивідуальний для кожного способу оплати)
* додали поле “Код податку”
* додали поле “Службова інформація”, значення якого відображатиметься в нижній частині чеку
* додали режим логування
! ПРИ ОНОВЛЕННІ ДО ЦІЄЇ ВЕРСІЇ ПЕРЕЗБЕРЕЖІТЬ НАЛАШТУВАННЯ ПЛАГІНА І ПРОПИШІТЬ КОД ПОДАТКУ ТА СТАТУСИ ЗАМОВЛЕНЬ ВІДПОВІДНО ДО СПОСОБІВ ОПЛАТИ

= 0.7.1 =
* повідомлення з помилкою у разі не створення чеку зроблено більш інформативним
* виправлено незначні баги

= 0.7.0 =
* додано можливість прикріпляти податковий номер до кожного товару з замовлення
* виправлено незначні баги

= 0.6.4 =
* виправлено баг пов'язаний отримання увімкнених платіжних шлюзів

= 0.6.3 =
* виправлено незначні баги
* вдосконалено механізм моніторингу стабільності плагіна

= 0.6.2 =
* додали механізм моніторингу стабільності плагіна
* налаштована сумісність з WooCommerce 5.9.0

= 0.6.1 =
* виправлено незначні баги
* налаштована сумісність з WooCommerce 5.8.0

= 0.6.0 =
* додано можливість вибору статусів замовлення при зміні на які автоматично створюватиметься чек

= 0.5.2 =
* додано підказки до опцій на сторінці налаштувань
* додано можливість ввімкнення тестового режиму
* виправлено незначні баги

= 0.5.1 =
* налаштована сумісність з WordPress 5.8.1 і WooCommerce 5.7.1
* виправлено незначні баги

= 0.5.0 =
* додано опцію "Спосіб підпису"
* додано можливість пропускати створення чека при активній опції "Автоматично створювати чеки при статусі Виконано"
* налаштована сумісність з WordPress 5.8 і WooCommerce 5.5.1
* виправлено незначні баги

= 0.4.1 =
* виправлено критичну помилку
* виправлено незначні баги

= 0.4.0 =
* додано функцію автоматичного відкриття зміни
* налаштована сумісність з WordPress 5.7.2 і WooCommerce 5.3.0
* виправлена функція автоматичного створення чеку при статусі Виконано
* виправлено незначні баги

= 0.3.1 =
* виправлено помилку з e-mail покупця
* ім’я і прізвище касира можна задавати в налаштуваннях плагіна

= 0.2.3 =
* виправлено передаванням кількості товарів

= 0.2.2 =
* налаштована сумісність з WordPress 5.6 і WooCommerce 4.8
* виправлено помилку з кількістю

= 0.2.1 =
* виправлено незначні баги

= 0.1.0 =
* незначні правки коду

= 0.0.1 =
* beta-версія плагіна
