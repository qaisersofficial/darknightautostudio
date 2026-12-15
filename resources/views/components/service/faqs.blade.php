@props(['service'])
@if (! empty($service->faqs))
    <section class="mt-14" aria-labelledby="faq-heading">
        <h2 id="faq-heading" class="text-3xl sm:text-4xl">{{ $service->block('faq.heading') ?: 'Questions and Answers' }}</h2>
        <div class="mt-6 max-w-3xl space-y-6">
            @foreach ($service->faqs as $faq)
                <div>
                    <h3 class="text-xl">{{ $faq['question'] }}</h3>
                    <p class="mt-2">{{ $faq['answer'] }}</p>
                </div>
            @endforeach
        </div>
    </section>
@endif
