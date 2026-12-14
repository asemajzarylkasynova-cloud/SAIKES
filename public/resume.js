'use strict';
(() => {
 const rows = `ТҮЙІНДЕМЕ ҮЛГІСІ|ШАБЛОН РЕЗЮМЕ|RÉSUMÉ TEMPLATE
Түйіндемедегі сурет|Фото для резюме|Résumé photo
Сурет міндетті емес. Қоссаң, жеке алдын ала қарауда және жүктеген PDF-те көрінеді.|Фото необязательно. Оно появится в личном предпросмотре и в скачанном PDF.|A photo is optional. It appears in your private preview and downloaded PDF.
JPEG немесе PNG, 1,5 МБ-қа дейін. HEIC ашылмаса, JPEG ретінде сақта.|JPEG или PNG до 1,5 МБ. Если фото в HEIC, сохрани его как JPEG.|JPEG or PNG up to 1.5 MB. If the photo is HEIC, save it as JPEG.
JPEG немесе PNG суретін таңда. Шегі 1,5 МБ.|Выбери JPEG или PNG до 1,5 МБ.|Choose a JPEG or PNG up to 1.5 MB.
Суретті ауыстыру|Заменить фото|Replace photo
Сурет қосу|Добавить фото|Add photo
Бейіндегі суретті пайдалану|Взять фото из профиля|Use profile photo
Түйіндемеме рұқсат берген жұмыс берушілерге осы суретті көрсету.|Показывать это фото работодателям, которым я открыла доступ к резюме.|Show this photo to employers I’ve shared my résumé with.
Көрінуін сақтау|Сохранить видимость|Save visibility
Суретті өшіру|Удалить фото|Remove photo
Түйіндеменің суреті жаңартылды.|Фото резюме обновлено.|Résumé photo updated.
Серверде сурет өңдеу қолжетімсіз.|Обработка фото на сервере недоступна.|Image processing is not available on the server.
Бейінде сурет жоқ.|В профиле пока нет фото.|There is no profile photo yet.
Мәтін немесе дауыс|Текст или голос|Text or voice
Түйіндеме жасау|Создать резюме|Create résumé
Микрофон іске қосылмаса, мәтін жолағын басып, телефон пернетақтасындағы 🎙 белгісін пайдалан немесе мәтінді қолмен жаз.|Если микрофон сайта не включился, нажми на поле и используй 🎙 на клавиатуре телефона или введи текст вручную.|If the site microphone does not start, tap the text box and use 🎙 on your phone keyboard, or type instead.
Тыныс белгісі қажет емес. Жергілікті көмекші мәтінді бөлімдерге бөледі және ойдан дерек қоспайды. Сыртқы AI қосылмаған.|Знаки препинания не обязательны. Локальный помощник разложит рассказ по разделам, не добавляя выдуманных фактов. Внешний ИИ не подключён.|Punctuation is optional. The local helper sorts your text into sections without inventing facts. External AI is not connected.
Мамандық, дағды немесе оқуың туралы кемінде бір дерек жаз.|Напиши хотя бы один факт о профессии, навыках или учёбе.|Add at least one fact about your role, skills, or education.
Тек өзің білетін деректерді қалдыр. Бос бөлімдер PDF-ке кірмейді.|Оставь только точные сведения. Пустые разделы не попадут в PDF.|Keep only accurate details. Blank sections will not appear in the PDF.
Сақтау және PDF жүктеу|Сохранить и скачать PDF|Save and download PDF
Тек сақтау|Только сохранить|Save only
PDF жүктеп алу|Скачать PDF|Download PDF
Алдын ала қарау|Предпросмотр|Preview
PDF файлын осы жерден бірден жүктеп алуға болады.|PDF можно скачать прямо отсюда.|Download the PDF directly here.
Менің түйіндемем|Моё резюме|My résumé
ЖҰМЫС ІЗДЕУШІ КАБИНЕТІ|КАБИНЕТ СОИСКАТЕЛЯ|CANDIDATE WORKSPACE
ЖҰМЫС БЕРУШІ КАБИНЕТІ|КАБИНЕТ РАБОТОДАТЕЛЯ|EMPLOYER WORKSPACE
Кандидаттың түйіндемесі|Резюме кандидата|Candidate résumé
Тек осы өтінімге берілген деректер көрсетіледі.|Здесь видно только то, чем кандидат поделился в этом отклике.|Only the information shared for this application is shown.
Дайын файлыңды жүкте немесе өзің туралы айтып, өңдеуге болатын түйіндеме құрастыр.|Загрузи готовый файл или расскажи о себе, чтобы собрать черновик, который можно отредактировать.|Upload an existing file or tell us about yourself to build an editable draft.
Түйіндеме құрастыру|Собрать резюме|Build a résumé
Файл жүктеу|Загрузить файл|Upload a file
МӘТІН НЕМЕСЕ ДАУЫС|ТЕКСТ ИЛИ ГОЛОС|TEXT OR VOICE
Өзің туралы айт|Расскажи о себе|Tell us about yourself
Қандай жұмыс іздеп жүрсің? Қайда оқыдың, не істедің, қандай құралдарды білесің?|Какую работу ищешь? Где учился, что делал и какими инструментами владеешь?|What job do you want? Where did you study, what have you done, and what tools do you use?
Әңгімең|Твой рассказ|Your story
Мысал: Дизайнер жұмысын іздеймін. Университетте маркетинг оқыдым. Figma-да мобильді қосымша прототипін жасадым.|Пример: Ищу работу дизайнером. Училась на маркетолога. Сделала прототип мобильного приложения в Figma.|Example: I want a design role. I studied marketing and built a mobile app prototype in Figma.
Микрофон|Микрофон|Microphone
Диктовканы браузердің дауыс қызметі өңдейді. Мәтінді жібермей тұрып тексер.|Диктовку обрабатывает голосовая служба браузера. Проверь текст перед отправкой.|Your browser’s speech service handles dictation. Review the text before sending it.
AI пайдалану үшін осы мәтінді OpenAI-ға жіберуге келісемін. Жеке нөмірлер мен мекенжайды жазба.|Согласен отправить этот текст в OpenAI для обработки. Не указывай личные номера и домашний адрес.|I agree to send this text to OpenAI for processing. Do not include personal ID numbers or a home address.
Жергілікті көмекші мәтініңді бөлімдерге бөледі. Сыртқы AI қосылмаған.|Локальный помощник разложит рассказ по разделам. Внешний ИИ не подключён.|The local assistant sorts your story into sections. External AI is not connected.
Нұсқаны құрастыру|Собрать черновик|Build draft
ДАЙЫН ТҮЙІНДЕМЕ|ГОТОВОЕ РЕЗЮМЕ|EXISTING RÉSUMÉ
Өз файлыңды жүкте|Загрузи свой файл|Upload your file
PDF немесе DOCX, 2 МБ-қа дейін. Файл сілтемесі ашық жарияланбайды.|PDF или DOCX до 2 МБ. Публичная ссылка на файл не создаётся.|PDF or DOCX, up to 2 MB. There is no public link to the file.
Түйіндеме файлы|Файл резюме|Résumé file
Файлды ауыстыру|Заменить файл|Replace file
Файлды жүктеу|Загрузить файл|Upload file
Жүктеп алу|Скачать|Download
Файлды өшіру|Удалить файл|Delete file
Түйіндемені өңдеу|Редактировать резюме|Edit your résumé
Толықтыруға болатын тұстар|Что можно дополнить|What you could add
Қандай жұмыс іздеп жүрсің? Мамандықтың атауын жаз.|Какую работу ищешь? Назови должность.|What job do you want? Enter the role.
Қандай дағдыларың немесе қолданатын құралдарың бар?|Какие навыки или инструменты у тебя есть?|What skills or tools do you use?
Қайда, қай жылдары жұмыс істедің? Тәжірибең болмаса, тағылымдама не оқу жобаң туралы айт.|Где и в какие годы ты работал? Если опыта нет, расскажи о стажировке или учебном проекте.|Where and when have you worked? If you’re just starting out, mention an internship or coursework project.
Қайда және қандай мамандықта оқыдың? Курстар болса, қоса кет.|Где и по какой специальности ты учился? Можно добавить курсы.|Where and what did you study? Include courses if relevant.
Қандай жоба жасадың? Не істедің және нәтиже қандай болды?|Какой проект ты сделал? Что именно сделал и какой результат получил?|What did you build, what did you contribute, and what was the result?
Жауаптарды тиісті бөлімге өзің қоса аласың.|Добавь ответы в подходящие разделы.|Add your answers to the relevant sections.
Қалаған қызмет|Желаемая должность|Desired role
Мен туралы|О себе|About me
Кәсіби дағдылар|Профессиональные навыки|Professional skills
Жұмыс тәжірибесі|Опыт работы|Work experience
Білім және курстар|Образование и курсы|Education and training
Жобалар мен жетістіктер|Проекты и достижения|Projects and achievements
Түйіндемені сақтау|Сохранить резюме|Save résumé
Кім көретінін басқару|Настроить доступ|Manage access
Мәтін ретінде жүктеп алу|Скачать текстом|Download as text
Мәтіндік нұсқаны өшіру|Удалить текстовую версию|Delete written résumé
Түйіндемені кім көре алады?|Кто видит резюме?|Who can see your résumé?
Рұқсатты әр өтінімге өзің бересің. Жұмыс беруші түйіндеменің қазіргі нұсқасын көреді. Рұқсатты кез келген уақытта жаба аласың, бірақ бұрын жүктеп алынған көшірме өшпейді.|Доступ даётся отдельно для каждого отклика. Работодатель увидит текущую версию. Доступ можно отозвать, но это не удалит скачанные копии.|Sharing is per application. The employer sees your current version. You can revoke access, but it won’t erase previously downloaded copies.
Әзірге өтінім жібермедің.|Ты ещё не отправлял отклики.|You haven’t applied yet.
Рұқсатты жабу|Отозвать доступ|Revoke access
Осы өтінімге рұқсат беру|Открыть доступ для отклика|Share with this application
ТҮЙІНДЕМЕ|РЕЗЮМЕ|RÉSUMÉ
Қазір көруге болатын түйіндеме жоқ.|Нет доступной версии резюме.|There is no résumé version available.
Қоса берілген файлды жүктеп алу|Скачать приложенный файл|Download attached file
Басып шығару|Распечатать|Print
Жергілікті көмекші тек сен жазған деректерді бөлімдерге бөлді.|Локальный помощник разложил твой рассказ по разделам.|The local assistant organized only the details you supplied.
AI қазір қолжетімсіз.|ИИ сейчас недоступен.|AI is currently unavailable.
Жергілікті нұсқа жасалды.|Собран локальный черновик.|A local draft was created.
AI сенің мәтініңнен түйіндеме құрастырды.|ИИ собрал черновик из твоего текста.|AI assembled a draft from your text.
Түйіндемені алдын ала қарау|Предпросмотр резюме|Preview résumé
Алдын ала қарау және PDF|Предпросмотр и PDF|Preview and PDF
PDF керек болса, басып шығару мәзірінен «PDF ретінде сақтау» тармағын таңда.|Чтобы получить PDF, в окне печати выбери «Сохранить как PDF».|To export a PDF, choose Save as PDF in the browser’s Print dialog.
Өңдеуге оралу|Вернуться к редактированию|Back to editing
Сақтамас бұрын мәтінді тексер.|Проверь текст перед сохранением.|Review the text before saving.
Түйіндеме сақталды.|Резюме сохранено.|Résumé saved.
Түйіндеме файлы жүктелді.|Файл резюме загружен.|Résumé file uploaded.
Таңдалған нұсқа өшірілді.|Эта версия удалена.|This version was deleted.
Осы өтінім үшін қолжетімділік ашылды.|Работодатель по этому отклику теперь видит резюме.|The employer can now access your résumé for this application.
Осы өтінім үшін қолжетімділік жабылды.|Доступ для этого отклика закрыт.|Access for this application was revoked.
Бұл серверде DOCX файлын тексеру қолжетімсіз. PDF жүкте немесе серверде PHP zip кеңейтімін қос.|На сервере недоступна проверка DOCX. Загрузи PDF или включи расширение PHP zip.|DOCX validation is unavailable on the server. Upload a PDF or enable PHP zip.
PDF немесе DOCX файлын таңда. Файл 2 МБ-тан аспауы керек.|Выбери PDF или DOCX размером до 2 МБ.|Choose a PDF or DOCX up to 2 MB.
Файл PDF не DOCX форматына сай емес.|Файл не соответствует формату PDF или DOCX.|The file is not a valid PDF or DOCX.
Қалаған қызметті немесе түйіндеменің кемінде бір бөлімін толтыр.|Заполни желаемую должность или хотя бы один раздел резюме.|Enter a desired role or fill out at least one résumé section.
Өзің туралы бірнеше сөз жаз немесе дауыспен айт.|Напиши или надиктуй несколько слов о себе.|Type or dictate a few words about yourself.
Құпиялылық: бұл өтінімге түйіндеме берілмеген немесе қолжетімділік алынып тасталған.|Резюме не приложено к этому отклику или доступ отозван.|No résumé was shared with this application, or access was revoked.
Түйіндеме файлы табылмады.|Файл резюме не найден.|Résumé file not found.
Әрекетті орындау мүмкін болмады. Кейін қайталап көр.|Не удалось выполнить действие. Попробуй ещё раз позже.|Could not finish this action. Try again later.
Алдымен түйіндемені сақта немесе файл жүкте.|Сначала сохрани резюме или загрузи файл.|Save a résumé or upload a file first.
Тыңдап тұрмын. Өзің туралы айт.|Слушаю. Расскажи о себе.|Listening. Tell us about yourself.
Мәтін қосылды. Оны тексеріп, толықтыра аласың.|Текст добавлен. Его можно проверить и дополнить.|Text added. You can review and edit it.`;
 const strings=Object.fromEntries(rows.split('\n').map(line=>{const [key,ru,en]=line.split('|');return [key,[ru,en]];}));
 window.SaikesI18n?.add(strings);
 const el=document.querySelector('#resume-story'), button=document.querySelector('#resume-mic'), voice=document.querySelector('#resume-voice'), status=document.querySelector('#resume-mic-status');
 const print=document.querySelector('#resume-print');
 print?.addEventListener('click',()=>window.print());
 function applyLang(){
  const lang=window.SaikesI18n?.lang??document.documentElement.lang??'kk';
  document.querySelectorAll('[data-resume-download]').forEach(a=>{const url=new URL(a.href);url.searchParams.set('lang',lang);a.href=url.href;});
  document.querySelectorAll('[data-resume-lang]').forEach(input=>{input.value=lang;});
  if(el)window.SaikesI18n?.setAttr(el,'placeholder',el.dataset.placeholder);
  if(voice&&!voice.dataset.chosen)voice.value=({kk:'kk-KZ',ru:'ru-RU',en:'en-US'})[lang]??'kk-KZ';
 }
 applyLang();
 window.addEventListener('saikes:languagechange',applyLang);
 voice?.addEventListener('change',()=>{voice.dataset.chosen='1';});
 window.SaikesDictation?.mount({input:el,button,status,language:voice,append:true,limit:5000,maxTime:120000});
})();
