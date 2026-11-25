<template>
    <div class="min-h-screen bg-white text-black">
        <header class="border-b">
            <nav class="mx-auto flex max-w-6xl items-center justify-between p-4">
                <a href="/shop" class="text-xl font-bold">My Shop</a>
                <div class="flex gap-4 text-sm">
                    <a href="/login">Log in</a>
                    <a href="/register">Register</a>
                </div>
            </nav>
        </header>
        <main>
            <slot />
        </main>
    </div>
</template>