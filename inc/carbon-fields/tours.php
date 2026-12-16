<?php

if ( !defined ("ABSPATH") ) {exit;}

use Carbon_Fields\Container;
use Carbon_Fields\Field;

add_action('carbon_fields_register_fields', 'crb_attach_page_and_tour_fields');
function crb_attach_page_and_tour_fields() {
    // 1. Поля для шаблона страницы (Hero-блок и фильтрация)
    Container::make('post_meta', 'Настройки страницы расписания')
        ->where('post_template', '=', 'template-tour-schedule.php')
        ->add_fields(array(
            // Поля для Hero-блока
            Field::make('text', 'hero_title', 'Заголовок Hero')->set_help_text('Чтобы перенести строку, поставьте в этом месте &lt;br&gt; — например: Походы &lt;br&gt;выходного дня'),
            Field::make('textarea', 'hero_desc', 'Краткое описание на главном экране'),
            Field::make('image', 'hero_bg', 'Фоновое изображение')->set_value_type('url'),
            Field::make('select', 'hero_position', 'Что важнее на фоне (обложка — широкая полоса)')
                ->add_options(array(
                    '' => 'По центру',
                    'top-edge' => 'Самый верх кадра (например, купол или вершина)',
                    'top' => 'Верх кадра',
                    'bottom' => 'Низ кадра',
                )),

            // Настройка фильтрации туров для этой страницы
            Field::make('select', 'tour_type_filter', ' Какие туры выводить на этой странице?')
                ->add_options(array(
                    'all' => 'Все',
                    'local_tours' => 'Горы: местные туры',
                    'intl_tours' => 'Горы: выездные туры',
                    'intl_excursions' => 'Экскурсионные туры',
                    'kids_tours' => 'Школьные поездки',
                    'jeep_tours' => 'Jeep Trip',
                )),
        ));

    // Описание направления и форматы — между Hero и расписанием. Блок выводится, только если заполнен
    Container::make('post_meta', 'Описание направления и форматы')
        ->where('post_template', '=', 'template-tour-schedule.php')
        ->add_fields(array(
            Field::make('text', 'schedule_about_title', 'Заголовок описания'),
            Field::make('textarea', 'schedule_about_text', 'Текст описания')
                ->set_help_text('Абзацы разделяйте пустой строкой. Если пусто — желтый блок описания не выводится'),
            Field::make('complex', 'schedule_about_meta', 'Плашки под описанием')
                ->setup_labels(array('plural_name' => 'Плашки', 'singular_name' => 'плашку'))
                ->set_max(5)
                ->add_fields(array(
                    Field::make('text', 'label', 'Подпись (например: Где:)')->set_width(50),
                    Field::make('text', 'text', 'Значение')->set_width(50),
                ))
                ->set_header_template('<%- label %>'),

            Field::make('text', 'schedule_formats_title', 'Заголовок вкладок')->set_default_value('Продолжительность походов'),
            Field::make('text', 'schedule_routes_title', 'Заголовок списка маршрутов')->set_default_value('Маршруты'),
            Field::make('complex', 'schedule_formats', 'Форматы (вкладки)')
                ->setup_labels(array('plural_name' => 'Форматы', 'singular_name' => 'формат'))
                ->set_layout('tabbed-horizontal')
                ->add_fields(array(
                    Field::make('text', 'tab', 'Название вкладки (например: 1 день)'),
                    Field::make('text', 'title', 'Заголовок формата (например: Однодневные туры)'),
                    Field::make('textarea', 'text', 'Как проходит')
                        ->set_help_text('Абзацы разделяйте пустой строкой'),
                    Field::make('textarea', 'included', 'Что входит в стоимость (каждый пункт с новой строки)'),
                    Field::make('textarea', 'routes', 'Маршруты (каждый с новой строки)'),
                ))
                ->set_header_template('<%- tab %>'),
        ));
}

// 2. Регистрируем кастомный тип записей "Туры и экскурсии" (если еще не создан)
add_action('init', 'register_tours_cpt');
function register_tours_cpt() {
    register_post_type('tours', array(
        'labels' => array(
            'name' => 'Туры и экскурсии',
            'singular_name' => 'Тур/Экскурсия',
            'add_new' => 'Добавить тур/экскурсию',
            'add_new_item' => 'Добавить новый тур',
            'edit_item' => 'Редактировать тур',
        ),
        'public' => true,
        'has_archive' => false,
        'supports' => array('title', 'editor', 'thumbnail', 'excerpt', 'page-attributes'),
        'menu_icon' => 'dashicons-palmtree',
    ));
}

// 3. Добавляем таксономию или просто категорию Carbon Fields для разделения типов туров
add_action('carbon_fields_register_fields', 'crb_attach_tour_type');
function crb_attach_tour_type() {
    Container::make('post_meta', 'Параметры тура')
        ->where('post_type', '=', 'tours')
        ->add_fields(array(
            Field::make('select', 'tour_type', 'Раздел сайта')
                ->add_options(array(
                    'local_tours' => 'Горы: местные туры',
                    'intl_tours' => 'Горы: выездные туры',
                    'intl_excursions' => 'Экскурсионные туры',
                    'kids_tours' => 'Школьные поездки',
                    'jeep_tours' => 'Jeep Trip',
                ))
                ->set_help_text('Основной раздел, в котором тур показывается на сайте'),
            Field::make('set', 'tour_extra_types', 'Показывать также в разделах')
                ->add_options(array(
                    'local_tours' => 'Горы: местные туры',
                    'intl_tours' => 'Горы: выездные туры',
                    'intl_excursions' => 'Экскурсионные туры',
                    'kids_tours' => 'Школьные поездки',
                    'jeep_tours' => 'Jeep Trip',
                ))
                ->set_help_text('Необязательно. Отметьте, если тур нужно показать ещё в одном разделе. Например, Япония — школьная поездка и одновременно экскурсионный тур'),
            Field::make('select', 'tour_region', 'Россия или за рубеж')
                ->add_options(array(
                    '' => '—',
                    'russia' => 'По России',
                    'abroad' => 'За рубеж',
                ))
                ->set_help_text('Определяет, под какой кнопкой фильтра на странице раздела появится тур: «По России» — первая, «За рубеж» — вторая. Нужно для экскурсионных туров, школьных поездок и Jeep Trip, для горных туров можно не заполнять'),
            Field::make('select', 'tour_level', 'Уровень (кнопки-фильтры многодневных туров)')
                ->add_options(array(
                    'beginner' => 'Для начинающих',
                    'amateur'  => 'Для любителей',
                    'advanced' => 'Для продвинутых',
                ))
                ->set_default_value('amateur')
                ->set_help_text('Нужно для горных многодневных туров. Порядок туров в списке — поле «Порядок» справа: меньше число — выше'),
            // «Популярный тур» убран из формы: фильтр «Популярные туры» заменён уровнями (клиент, 11.12). Данные в базе остаются
            Field::make('select', 'tour_duration', 'Длительность (для фильтра)')
                ->set_help_text('Нужна для кнопок-фильтров по длительности. Сам текст на сайте задаётся ниже, в поле «Продолжительность»')
                ->add_options(array(
                    '1' => 'Однодневный',
                    '2' => 'Двухдневный',
                    '3' => '3-х дневный',
                    '5' => '5-ти дневный',
                    '7' => '7-ми дневный',
                    'other' => 'Другое',
                )),
            Field::make('text', 'tour_start_date', 'Дата начала (текстом, например: 28 июня 2026)')
                ->set_help_text('Показывается в карточке тура. Если даты нет, в карточке будет продолжительность'),
            Field::make('select', 'tour_difficulty_stars', 'Уровень сложности (иконки в карточке)')
                ->set_help_text('У школьных поездок иконки сложности не показываются')
                ->add_options(array(
                    '1' => '1 из 5',
                    '2' => '2 из 5',
                    '3' => '3 из 5',
                    '4' => '4 из 5',
                    '5' => '5 из 5',
                )),
        ));
}

add_action('carbon_fields_register_fields', 'crb_attach_single_tour_fields');
function crb_attach_single_tour_fields() {
    Container::make('post_meta', 'Детали тура / Экскурсии')
        ->where('post_type', '=', 'tours')
        ->add_fields(array(
            Field::make('image', 'tour_hero_image', 'Широкая обложка страницы тура')
                ->set_help_text('Необязательно. Если пусто — на странице тура стоит та же картинка, что и в карточке (изображение записи)'),
            Field::make('select', 'tour_hero_position', 'Что важнее на обложке (обложка — широкая полоса, фото обрезается)')
                ->add_options(array(
                    '' => 'По центру',
                    'top-edge' => 'Самый верх кадра (например, купол или вершина)',
                    'top' => 'Верх кадра',
                    'bottom' => 'Низ кадра',
                )),

            // 1. Блок "Описание тура" (желтая плашка)
            Field::make('textarea', 'tour_hero_description', 'Описание тура')
                ->set_help_text('Текст в блоке «Описание тура» на странице тура. Абзацы разделяйте пустой строкой. Если пусто — берётся текст из «Отрывка»'),
            Field::make('text', 'tour_where', 'Где (например: Кавказ, Эльбрус)')
                ->set_help_text('Плашка на странице тура. Незаполненные плашки на сайте не показываются'),
            Field::make('text', 'tour_when', 'Когда (например: июль — август)')
                ->set_help_text('Плашка на странице тура'),
            Field::make('text', 'tour_duration_days', 'Продолжительность (например: 4 дня / 3 ночи)')
                ->set_help_text('Текст на странице тура. В карточке показывается, если не указана дата начала'),
            Field::make('text', 'tour_difficulty', 'Сложность (например: доступно всем)')
                ->set_help_text('Текст на странице тура. У школьных поездок выводится как «Для кого». У экскурсионных туров не показывается'),
            Field::make('text', 'tour_format', 'Формат (например: Автобусно-пешеходный тур)')
                ->set_help_text('Текст на странице тура, рядом с продолжительностью и сложностью. У экскурсионных туров не показывается'),

            // 2. Блок "Программа по дням" (Сложный повторяемый элемент)
            Field::make('complex', 'tour_program', 'Программа по дням')
                ->setup_labels(array('plural_name' => 'Дни', 'singular_name' => 'день'))
                ->set_layout('tabbed-vertical')
                ->add_fields(array(
                    Field::make('text', 'day_number', 'Номер дня (например: 1 день)'),
                    Field::make('text', 'day_title', 'Название дня'),
                    Field::make('media_gallery', 'day_images', 'Фотографии дня')
                        ->set_help_text('Можно выбрать несколько — на сайте будет слайдер. Посетитель может увеличить фото нажатием'),
                    Field::make('image', 'day_img', 'Картинка дня (старое поле)')->set_value_type('url')
                        ->set_help_text('Лучше используйте «Фотографии дня». Эта картинка показывается, только если «Фотографии дня» пусты'),

                    Field::make('complex', 'day_points', 'Пункты программы на этот день')
                ->setup_labels(array('plural_name' => 'Пункты', 'singular_name' => 'пункт'))
                        ->add_fields(array(
                            Field::make('text', 'point_text', 'Текст пункта')
                        ))
                        ->set_header_template('<%- point_text %>')
                        ->set_layout('tabbed-vertical')
                )),

            // 3. Условия участия
            Field::make('textarea', 'tour_included', 'Что включено (каждый пункт с новой строки)'),
            Field::make('textarea', 'tour_excluded', 'Что НЕ включено (каждый пункт с новой строки)'),
            Field::make('text', 'tour_price', 'Стоимость от (цифра или строка, например: 25 000)')
                ->set_help_text('На сайте выводится как «от 25 000 ₽». Если пусто — «по запросу»'),
            Field::make('select', 'tour_currency', 'Валюта стоимости')
                ->add_options(array(
                    'rub' => '₽',
                    'usd' => '$',
                ))
                ->set_default_value('rub'),

            // Галерея и гиды скрыты из формы: в шаблоне тура эти блоки сейчас не выводятся (данные в базе сохраняются)
            Field::make('association', 'tour_reviews', 'Отзывы для страницы тура')
                ->set_types(array(
                    array(
                        'type'      => 'post',
                        'post_type' => 'reviews',
                    )
                ))
                ->set_help_text('Если отзывы не выбраны, на странице будут показаны последние опубликованные отзывы.'),

            Field::make('complex', 'tour_more_info', 'Дополнительная информация')
                ->setup_labels(array('plural_name' => 'Разделы', 'singular_name' => 'раздел'))
                ->set_help_text('Необязательно. Например, что взять с собой: разделы «Обувь», «Одежда» с пунктами')
                ->set_layout('tabbed-vertical')
                ->add_fields(array(
                    Field::make('text', 'more_info_title', 'Заголовок раздела')
                        ->set_help_text('Например: Обувь или Одежда'),
                    Field::make('complex', 'more_info_items', 'Пункты раздела')
                ->setup_labels(array('plural_name' => 'Пункты', 'singular_name' => 'пункт'))
                        ->set_layout('tabbed-vertical')
                        ->add_fields(array(
                            Field::make('text', 'more_info_text', 'Текст пункта'),
                        ))
                        ->set_header_template('<%- more_info_text %>'),
                ))
                ->set_header_template('<%- more_info_title %>'),
        ));
}
