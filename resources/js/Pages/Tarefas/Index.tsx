import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { FormEvent, useOptimistic, useTransition } from 'react';

interface Tag {
    id: number;
    nome: string;
}

interface Projeto {
    id: number;
    nome: string;
    cor: string;
}

interface Tarefa {
    id: number;
    titulo: string;
    prioridade: number;
    vence_em: string | null;
    concluida_em: string | null;
    dependencias_pendentes: number;
    projeto: Projeto | null;
    tags: Tag[];
}

interface Filtros {
    visao: string;
    busca: string;
    projeto: number | null;
}

const VISOES = [
    { chave: 'todas', rotulo: 'Todas' },
    { chave: 'hoje', rotulo: 'Hoje' },
    { chave: 'atrasadas', rotulo: 'Atrasadas' },
    { chave: 'pendentes', rotulo: 'Pendentes' },
    { chave: 'concluidas', rotulo: 'Concluídas' },
];

export default function Index({
    tarefas,
    projetos,
    filtros,
}: {
    tarefas: Tarefa[];
    projetos: Projeto[];
    filtros: Filtros;
}) {
    const form = useForm({ titulo: '', prioridade: 2 });

    // Atualização otimista: a marca de concluída aparece na hora; se o servidor
    // recusar (dependência pendente), o useOptimistic descarta a versão local
    // e a lista volta ao que o servidor mandou por último.
    const [otimistas, marcarOtimista] = useOptimistic(tarefas, (atual, id: number) =>
        atual.map((t) => (t.id === id ? { ...t, concluida_em: new Date().toISOString() } : t)),
    );
    const [, iniciarTransicao] = useTransition();

    const criar = (evento: FormEvent) => {
        evento.preventDefault();
        form.post(route('tarefas.store'), {
            onSuccess: () => form.reset(),
            preserveScroll: true,
        });
    };

    const concluir = (tarefa: Tarefa) => {
        iniciarTransicao(() => {
            marcarOtimista(tarefa.id);
            router.post(
                route('tarefas.concluir', tarefa.id),
                {},
                { preserveScroll: true, preserveState: true },
            );
        });
    };

    const filtrar = (mudanca: Partial<Filtros>) => {
        router.get(route('tarefas.index'), { ...filtros, ...mudanca }, { preserveState: true });
    };

    return (
        <AuthenticatedLayout
            header={<h2 className="text-xl font-semibold text-gray-800">Tarefas</h2>}
        >
            <Head title="Tarefas" />

            <div className="mx-auto max-w-3xl space-y-6 p-6">
                <form onSubmit={criar} className="flex gap-2">
                    <input
                        value={form.data.titulo}
                        onChange={(e) => form.setData('titulo', e.target.value)}
                        placeholder="Nova tarefa"
                        maxLength={200}
                        className="flex-1 rounded-md border-gray-300 shadow-sm"
                    />
                    <select
                        value={form.data.prioridade}
                        onChange={(e) => form.setData('prioridade', Number(e.target.value))}
                        className="rounded-md border-gray-300"
                        aria-label="Prioridade"
                    >
                        <option value={1}>Alta</option>
                        <option value={2}>Média</option>
                        <option value={3}>Baixa</option>
                    </select>
                    <button
                        type="submit"
                        disabled={form.processing}
                        className="rounded-md bg-gray-800 px-4 py-2 text-white disabled:opacity-50"
                    >
                        Criar
                    </button>
                </form>
                {form.errors.titulo && <p className="text-sm text-red-600">{form.errors.titulo}</p>}

                <div className="flex flex-wrap items-center gap-2">
                    {VISOES.map((v) => (
                        <button
                            key={v.chave}
                            onClick={() => filtrar({ visao: v.chave })}
                            className={`rounded-full px-3 py-1 text-sm ${
                                filtros.visao === v.chave
                                    ? 'bg-gray-800 text-white'
                                    : 'bg-gray-100 text-gray-700'
                            }`}
                        >
                            {v.rotulo}
                        </button>
                    ))}
                    <input
                        defaultValue={filtros.busca}
                        onChange={(e) => filtrar({ busca: e.target.value })}
                        placeholder="Buscar…"
                        className="ml-auto rounded-md border-gray-300 text-sm"
                    />
                    <select
                        value={filtros.projeto ?? ''}
                        onChange={(e) =>
                            filtrar({ projeto: e.target.value ? Number(e.target.value) : null })
                        }
                        className="rounded-md border-gray-300 text-sm"
                        aria-label="Filtrar por projeto"
                    >
                        <option value="">Todos os projetos</option>
                        {projetos.map((p) => (
                            <option key={p.id} value={p.id}>
                                {p.nome}
                            </option>
                        ))}
                    </select>
                </div>

                {otimistas.length === 0 ? (
                    <p className="text-gray-500">Nenhuma tarefa nesta visão.</p>
                ) : (
                    <ul className="divide-y rounded-md border bg-white">
                        {otimistas.map((tarefa) => (
                            <li key={tarefa.id} className="flex items-center gap-3 p-3">
                                <input
                                    type="checkbox"
                                    checked={tarefa.concluida_em !== null}
                                    disabled={tarefa.concluida_em !== null}
                                    onChange={() => concluir(tarefa)}
                                    className="h-5 w-5 rounded"
                                    aria-label={`Concluir ${tarefa.titulo}`}
                                />
                                <div className="flex-1">
                                    <span
                                        className={
                                            tarefa.concluida_em ? 'text-gray-400 line-through' : ''
                                        }
                                    >
                                        {tarefa.titulo}
                                    </span>
                                    {tarefa.dependencias_pendentes > 0 && (
                                        <span className="ml-2 text-xs text-amber-600">
                                            depende de {tarefa.dependencias_pendentes} pendente(s)
                                        </span>
                                    )}
                                </div>
                                {tarefa.projeto && (
                                    <span
                                        className="rounded-full px-2 py-0.5 text-xs text-white"
                                        style={{ backgroundColor: tarefa.projeto.cor }}
                                    >
                                        {tarefa.projeto.nome}
                                    </span>
                                )}
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
