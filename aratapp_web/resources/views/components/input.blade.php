@props(['disabled' => false])

<input {{ $disabled ? 'disabled' : '' }} {!! $attributes->
merge(['class' => 'border-gray-300 bg-white-100 dark:text-black focus:border-green-500 dark:focus:border-green-600 focus:ring-green-500 dark:focus:ring-green-600 rounded-md shadow-sm']) !!}>
