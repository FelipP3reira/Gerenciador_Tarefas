import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

interface Projeto {
    id: number;
    nome: string;
    cor: string;
}

export default function Index({ projetos }: { projetos: Projeto[] }) {
    const form = useForm({ nome: '', cor: '#64748b' });

    const enviar = (evento: FormEvent) => {
        evento.preventDefault();
        form.post(route('projetos.store'), {
            onSuccess: () => form.reset(),
            preserveScroll: true,
        });
    };

    return (
        <AuthenticatedLayout
            header={<h2 className="text-xl font-semibold leading-tight text-gray-800">Projetos</h2>}
        >
            <Head title="Projetos" />

            <div className="mx-auto max-w-3xl space-y-6 p-6">
                <form onSubmit={enviar} className="flex items-start gap-2">
                    <div className="flex-1">
                        <input
                            value={form.data.nome}
                            onChange={(e) => form.setData('nome', e.target.value)}
                            placeholder="Nome do projeto"
                            maxLength={120}
                            className="w-full rounded-md border-gray-300 shadow-sm"
                        />
                        {form.errors.nome && (
                            <p className="mt-1 text-sm text-red-600">{form.errors.nome}</p>
                        )}
                    </div>
                    <input
                        type="color"
                        value={form.data.cor}
                        onChange={(e) => form.setData('cor', e.target.value)}
                        className="h-10 w-14 rounded-md border-gray-300"
                        aria-label="Cor do projeto"
                    />
                    <button
                        type="submit"
                        disabled={form.processing}
                        className="rounded-md bg-gray-800 px-4 py-2 text-white disabled:opacity-50"
                    >
                        Criar
                    </button>
                </form>

                {projetos.length === 0 ? (
                    <p className="text-gray-500">Nenhum projeto ainda.</p>
                ) : (
                    <ul className="divide-y rounded-md border bg-white">
                        {projetos.map((projeto) => (
                            <li key={projeto.id} className="flex items-center gap-3 p-3">
                                <span
                                    className="h-4 w-4 rounded-full"
                                    style={{ backgroundColor: projeto.cor }}
                                />
                                <span className="flex-1">{projeto.nome}</span>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
